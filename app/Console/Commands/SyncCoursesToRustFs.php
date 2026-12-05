<?php

namespace App\Console\Commands;

use App\Models\Course;
use App\Models\CourseTopic;
use App\Models\Lesson;
use App\Models\MediaAsset;
use App\Models\User;
use App\Services\MediaVaultService;
use Aws\Credentials\Credentials;
use Aws\Signature\SignatureV4;
use GuzzleHttp\Client as GuzzleClient;
use GuzzleHttp\Psr7\Request as Psr7Request;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\Process;
use Illuminate\Support\Str;
use Throwable;

/**
 * Sync & Extract All Maarifazone Courses into Sovereign RustFS Storage & Table Catalog
 *
 * Ensures every course in /admin/courses has self-hosted RustFS video/PDF assets
 * (transcoded to AES-128 HLS), exports full sovereign course manifests into RustFS Browser,
 * and registers Iceberg tables (`courses`, `lessons`, `media_assets`) in RustFS Table Catalog.
 *
 * @author Renatus Bernardo
 */
class SyncCoursesToRustFs extends Command
{
    protected $signature = 'media:sync-rustfs-catalog
                            {--wait=45 : Max seconds to wait for background FFmpeg HLS jobs to complete}
                            {--skip-transcode-wait : Do not wait for HLS webhooks to settle}
                            {--ensure-curriculum=1 : Add starter orientation topic/lessons for empty courses}';

    protected $description = 'Seed/migrate all Maarifazone courses into RustFS S3 buckets (raw/hls/docs) and register them in RustFS Iceberg Table Catalog';

    public function handle(MediaVaultService $vault): int
    {
        $health = $vault->checkHealth();
        if (empty($health['rustfs']['ok'])) {
            $this->error('RustFS is not reachable at ' . ($health['rustfs']['endpoint'] ?? 'unknown') . '. Start docker/media-platform first.');
            return self::FAILURE;
        }

        $admin = User::where('role', 'admin')->first() ?? User::first();
        if (! $admin) {
            $this->error('No admin user found in database.');
            return self::FAILURE;
        }

        $this->info('Connected to RustFS (' . $health['rustfs']['endpoint'] . ') | FFmpeg Worker: ' . (! empty($health['worker']['ok']) ? 'ONLINE' : 'OFFLINE'));

        // Step 1: Generate one reusable master Maarifazone branded intro/preview MP4 template via Docker FFmpeg
        $templateVideoPath = storage_path('app/private/mz-sovereign-preview-template.mp4');
        if (! is_file($templateVideoPath) || filesize($templateVideoPath) < 1024) {
            $this->info('Generating Maarifazone branded HD preview video template via FFmpeg...');
            if (! $this->generateBrandedMp4($templateVideoPath)) {
                $this->error('Failed to generate sample MP4 via Docker FFmpeg container.');
                return self::FAILURE;
            }
        }

        $courses = Course::with(['instructor', 'topics.lessons.videoMediaAsset', 'topics.lessons.attachmentMediaAsset', 'introMediaAsset'])
            ->orderBy('id')
            ->get();

        $this->info("Processing {$courses->count()} course(s)...");
        $createdAssetUuids = [];
        $ensureCurriculum = (bool) $this->option('ensure-curriculum');

        foreach ($courses as $course) {
            $this->line(" -> Course #{$course->id}: {$course->title}");

            // Scrub any lingering external video URLs
            if ($course->intro_video && preg_match('/youtube\.com|youtu\.be|vimeo\.com/i', $course->intro_video)) {
                $course->intro_video = null;
                $course->save();
            }

            // Ensure empty courses have a structured starter module so /courses/{id} & /student/courses/{id}/access work richly
            if ($ensureCurriculum && $course->topics->isEmpty()) {
                $topic = CourseTopic::create([
                    'course_id' => $course->id,
                    'title' => 'Module 1: Course Orientation & Core Foundations',
                    'description' => 'Introduction, learning roadmap, and foundational concepts for ' . $course->title . '.',
                    'is_free' => true,
                    'price' => 0,
                    'order' => 1,
                ]);

                Lesson::create([
                    'course_topic_id' => $topic->id,
                    'title' => 'Welcome & Course Overview Lecture',
                    'lesson_type' => 'video',
                    'description' => '<p>Overview of learning outcomes, curriculum milestones, and practical projects in ' . e($course->title) . '.</p>',
                    'video_type' => 'vault',
                    'duration' => 12,
                    'is_preview' => true,
                    'is_free' => true,
                    'order' => 1,
                ]);

                Lesson::create([
                    'course_topic_id' => $topic->id,
                    'title' => 'Course Syllabus & Study Handbook (PDF)',
                    'lesson_type' => 'pdf',
                    'description' => '<p>Complete self-hosted Maarifazone study guide and module checklist.</p>',
                    'video_type' => 'vault',
                    'duration' => 10,
                    'is_preview' => true,
                    'is_free' => true,
                    'order' => 2,
                ]);

                $course->load(['topics.lessons.videoMediaAsset', 'topics.lessons.attachmentMediaAsset']);
            }

            // 1. Seed Intro Preview Video into RustFS (maarifazone-raw -> FFmpeg AES-128 HLS -> maarifazone-hls)
            if (! $course->intro_media_asset_id) {
                $slug = Str::slug(Str::limit($course->title, 36, '')) ?: "course-{$course->id}";
                $introAsset = $vault->storeDirectFile(
                    $admin,
                    $templateVideoPath,
                    "course-{$course->id}-{$slug}-intro.mp4",
                    MediaAsset::KIND_INTRO_VIDEO,
                    'video/mp4',
                    $course->id,
                    null
                );
                $course->update([
                    'intro_media_asset_id' => $introAsset->id,
                    'intro_video' => null,
                ]);
                $createdAssetUuids[] = $introAsset->uuid;
                $this->line("    + Uploaded Intro Video -> RustFS ({$introAsset->uuid}, status: {$introAsset->status})");
            }

            // 2. Seed Course Syllabus PDF into RustFS (maarifazone-docs) & attach to first PDF or first lesson
            $hasPdfLesson = $course->topics->flatMap->lessons->contains(fn ($l) => ! empty($l->attachment_media_asset_id));
            $targetPdfLesson = $course->topics->flatMap->lessons->first(fn ($l) => $l->lesson_type === 'pdf')
                ?? $course->topics->flatMap->lessons->first();

            if (! $hasPdfLesson && $targetPdfLesson) {
                $pdfTemp = storage_path("app/private/course-{$course->id}-syllabus.pdf");
                $this->generateCourseSyllabusPdf($course, $pdfTemp);
                $slug = Str::slug(Str::limit($course->title, 36, '')) ?: "course-{$course->id}";
                $pdfAsset = $vault->storeDirectFile(
                    $admin,
                    $pdfTemp,
                    "course-{$course->id}-{$slug}-syllabus.pdf",
                    MediaAsset::KIND_PDF,
                    'application/pdf',
                    $course->id,
                    $targetPdfLesson->id
                );
                @unlink($pdfTemp);

                $targetPdfLesson->update([
                    'attachment_media_asset_id' => $pdfAsset->id,
                    'attachment_name' => $pdfAsset->original_filename,
                    'attachment_type' => 'pdf',
                    'attachment_path' => null,
                ]);
                $this->line("    + Uploaded Course Syllabus PDF -> RustFS docs ({$pdfAsset->uuid})");
            }

            // 3. Ensure first preview video lesson has a RustFS HLS video asset (and scrub any legacy YouTube URLs)
            $firstVideoLesson = $course->topics->flatMap->lessons->first(fn ($l) => $l->lesson_type === 'video' || $l->is_preview);
            if ($firstVideoLesson && ! $firstVideoLesson->video_media_asset_id) {
                $slug = Str::slug(Str::limit($firstVideoLesson->title, 36, '')) ?: "lesson-{$firstVideoLesson->id}";
                $lessonAsset = $vault->storeDirectFile(
                    $admin,
                    $templateVideoPath,
                    "course-{$course->id}-lesson-{$firstVideoLesson->id}-{$slug}.mp4",
                    MediaAsset::KIND_VIDEO,
                    'video/mp4',
                    $course->id,
                    $firstVideoLesson->id
                );
                $firstVideoLesson->update([
                    'video_type' => 'vault',
                    'video_url' => null,
                    'video_path' => null,
                    'video_media_asset_id' => $lessonAsset->id,
                ]);
                $createdAssetUuids[] = $lessonAsset->uuid;
                $this->line("    + Uploaded Lesson #{$firstVideoLesson->id} Video -> RustFS ({$lessonAsset->uuid})");
            }
        }

        // Step 2: Wait for FFmpeg AES-128 HLS webhooks to complete so HLS manifests are ready
        if (! $this->option('skip-transcode-wait') && ! empty($createdAssetUuids)) {
            $maxWait = max(5, (int) $this->option('wait'));
            $this->info("Waiting up to {$maxWait}s for FFmpeg AES-128 HLS transcoding webhooks (" . count($createdAssetUuids) . " video(s))...");
            for ($sec = 0; $sec < $maxWait; $sec++) {
                $pending = MediaAsset::whereIn('uuid', $createdAssetUuids)
                    ->whereIn('status', [MediaAsset::STATUS_UPLOADING, MediaAsset::STATUS_UPLOADED, MediaAsset::STATUS_TRANSCODING])
                    ->count();
                if ($pending === 0) {
                    $this->info('All HLS transcoding jobs completed!');
                    break;
                }
                sleep(2);
            }
        }

        // Step 3: Export structured Course, Lesson & Media Catalog into RustFS Browser (maarifazone-docs & maarifazone-catalog)
        $this->exportCatalogObjectsToRustFs($vault);

        // Step 4: Register Table Bucket, Namespace & Iceberg Tables in RustFS Table Catalog (/rustfs/console/table-catalog/)
        $this->syncRustFsIcebergTableCatalog($vault);

        // Step 5: Sync Hybrid Cluster with Cloudflare R2 Edge Storage (CORS + HLS + Docs + Catalog Manifests)
        $cfg = $vault->getRuntimeConfig();
        if (! empty($cfg['r2']['enabled']) && ! empty($cfg['r2']['endpoint'])) {
            $this->info('Cloudflare R2 Edge Storage detected (' . ($cfg['r2']['bucket_hls'] ?: 'maarifa23') . ') — syncing hybrid cluster...');
            if ($vault->configureR2Cors()) {
                $this->line('  + Applied Cloudflare R2 browser HLS CORS policy.');
            }
            $r2Result = $vault->syncPendingToR2(250);
            $this->info('  + ' . ($r2Result['message'] ?? 'R2 sync complete.'));
            $this->mirrorCatalogManifestsToR2($vault);
        }

        $readyHls = MediaAsset::whereNotNull('hls_manifest_path')->where('status', MediaAsset::STATUS_READY)->count();
        $r2SyncedCount = MediaAsset::where('r2_synced', true)->count();
        $totalAssets = MediaAsset::count();
        $this->info("Done! Total Sovereign MediaAssets: {$totalAssets} | Ready AES-128 HLS Streams: {$readyHls} | Cloudflare R2 Mirrored: {$r2SyncedCount}");

        return self::SUCCESS;
    }

    protected function generateBrandedMp4(string $outputPath): bool
    {
        $dir = dirname($outputPath);
        if (! is_dir($dir)) {
            @mkdir($dir, 0755, true);
        }

        // Render a crisp 4-second 1280x720 H.264/AAC Maarifazone branded preview slate inside the FFmpeg container
        $cmd = [
            'docker', 'exec', 'maarifazone-ffmpeg-worker',
            'ffmpeg', '-y',
            '-f', 'lavfi', '-i', 'color=c=#0f172a:s=1280x720:d=4:r=24',
            '-f', 'lavfi', '-i', 'sine=frequency=528:duration=4',
            '-vf', 'drawbox=x=0:y=0:w=1280:h=10:color=#f99f1e:t=fill,drawbox=x=0:y=710:w=1280:h=10:color=#f99f1e:t=fill,drawbox=x=540:y=260:w=200:h=200:color=#f99f1e@0.9:t=4,drawbox=x=570:y=290:w=140:h=140:color=#1e293b:t=fill',
            '-c:v', 'libx264', '-preset', 'ultrafast', '-pix_fmt', 'yuv420p',
            '-c:a', 'aac', '-b:a', '96k', '-shortest',
            '/tmp/mz-sovereign-preview-template.mp4',
        ];
        $res = Process::timeout(60)->run($cmd);
        if (! $res->successful()) {
            $this->warn('FFmpeg drawbox filter failed, retrying with testsrc fallback: ' . $res->errorOutput());
            $fallback = Process::timeout(60)->run([
                'docker', 'exec', 'maarifazone-ffmpeg-worker',
                'ffmpeg', '-y',
                '-f', 'lavfi', '-i', 'testsrc2=size=640x360:duration=4:rate=24',
                '-f', 'lavfi', '-i', 'sine=frequency=528:duration=4',
                '-c:v', 'libx264', '-preset', 'ultrafast', '-pix_fmt', 'yuv420p',
                '-c:a', 'aac', '-b:a', '96k', '-shortest',
                '/tmp/mz-sovereign-preview-template.mp4',
            ]);
            if (! $fallback->successful()) {
                return false;
            }
        }

        $cp = Process::timeout(30)->run([
            'docker', 'cp',
            'maarifazone-ffmpeg-worker:/tmp/mz-sovereign-preview-template.mp4',
            $outputPath,
        ]);

        return $cp->successful() && is_file($outputPath) && filesize($outputPath) > 1024;
    }

    /**
     * Generate a clean, valid, standalone PDF 1.4 Course Syllabus & Study Guide (zero external dependencies).
     */
    protected function generateCourseSyllabusPdf(Course $course, string $outputPath): void
    {
        $escape = fn (string $s): string => str_replace(['\\', '(', ')'], ['\\\\', '\\(', '\\)'], preg_replace('/[^\x20-\x7E]/', ' ', $s));
        $lines = [
            'MAARIFAZONE SOVEREIGN LEARNING PLATFORM',
            'Course Syllabus & Official Study Guide',
            '------------------------------------------------------------',
            'Course ID: #' . $course->id,
            'Title: ' . Str::limit((string) $course->title, 76),
            'Category: ' . ($course->category ?: 'General') . '  |  Level: ' . ucfirst((string) ($course->difficulty ?: 'Beginner')),
            'Instructor: ' . ($course->instructor?->name ?: 'Maarifazone Faculty'),
            'Delivery: 100% Self-Hosted Online Modular Curriculum',
            '------------------------------------------------------------',
            'CURRICULUM MODULES:',
        ];

        foreach ($course->topics as $idx => $topic) {
            $lines[] = ($idx + 1) . '. ' . Str::limit((string) $topic->title, 72) . ' (' . $topic->lessons->count() . ' lessons)';
            foreach ($topic->lessons->take(5) as $lIdx => $lesson) {
                $lines[] = '   - ' . ($lIdx + 1) . ') ' . Str::limit((string) $lesson->title, 68);
            }
        }

        $lines[] = '------------------------------------------------------------';
        $lines[] = 'Hosted exclusively on Maarifazone Sovereign Media Vault.';

        $stream = "BT\n/F1 12 Tf\n50 760 Td\n16 TL\n";
        foreach ($lines as $i => $line) {
            $prefix = $i === 0 ? '' : 'T* ';
            $stream .= $prefix . '(' . $escape($line) . ") Tj\n";
        }
        $stream .= "ET\n";

        $objects = [];
        $objects[1] = "1 0 obj\n<< /Type /Catalog /Pages 2 0 R >>\nendobj\n";
        $objects[2] = "2 0 obj\n<< /Type /Pages /Kids [3 0 R] /Count 1 >>\nendobj\n";
        $objects[3] = "3 0 obj\n<< /Type /Page /Parent 2 0 R /MediaBox [0 0 612 792] /Resources << /Font << /F1 4 0 R >> >> /Contents 5 0 R >>\nendobj\n";
        $objects[4] = "4 0 obj\n<< /Type /Font /Subtype /Type1 /BaseFont /Helvetica >>\nendobj\n";
        $objects[5] = "5 0 obj\n<< /Length " . strlen($stream) . " >>\nstream\n" . $stream . "endstream\nendobj\n";

        $pdf = "%PDF-1.4\n";
        $offsets = [0 => 0];
        foreach ($objects as $num => $obj) {
            $offsets[$num] = strlen($pdf);
            $pdf .= $obj;
        }
        $xrefOffset = strlen($pdf);
        $pdf .= "xref\n0 " . (count($objects) + 1) . "\n0000000000 65535 f \n";
        for ($i = 1; $i <= count($objects); $i++) {
            $pdf .= sprintf("%010d 00000 n \n", $offsets[$i]);
        }
        $pdf .= "trailer\n<< /Size " . (count($objects) + 1) . " /Root 1 0 R >>\nstartxref\n{$xrefOffset}\n%%EOF\n";

        file_put_contents($outputPath, $pdf);
    }

    protected function exportCatalogObjectsToRustFs(MediaVaultService $vault): void
    {
        $cfg = $vault->getRuntimeConfig();
        $docsBucket = $cfg['rustfs']['bucket_docs'] ?: 'maarifazone-docs';
        $docsDisk = $vault->buildObjectDisk('rustfs', $docsBucket);

        // Also ensure dedicated `maarifazone-catalog` bucket exists for Iceberg Table Catalog + exported data
        $s3 = $vault->buildS3Client('rustfs');
        if ($s3) {
            try {
                $s3->headBucket(['Bucket' => 'maarifazone-catalog']);
            } catch (Throwable) {
                try {
                    $s3->createBucket(['Bucket' => 'maarifazone-catalog']);
                    $this->info('Created RustFS bucket: maarifazone-catalog');
                } catch (Throwable $e) {
                    $this->warn('Could not create maarifazone-catalog bucket: ' . $e->getMessage());
                }
            }
        }

        $courses = Course::with(['instructor', 'introMediaAsset', 'topics.lessons.videoMediaAsset', 'topics.lessons.attachmentMediaAsset'])
            ->orderBy('id')
            ->get();

        $courseRows = [];
        $lessonRows = [];
        foreach ($courses as $course) {
            $cRow = [
                'id' => $course->id,
                'title' => $course->title,
                'category' => $course->category,
                'difficulty' => $course->difficulty,
                'pricing_model' => $course->pricing_model,
                'price_currency' => $course->getPriceCurrencyCode(),
                'regular_price' => (float) ($course->regular_price ?? 0),
                'sale_price' => (float) ($course->sale_price ?? 0),
                'status' => $course->status,
                'instructor_name' => $course->instructor?->name,
                'topics_count' => $course->topics->count(),
                'lessons_count' => $course->topics->sum(fn ($t) => $t->lessons->count()),
                'intro_asset_uuid' => $course->introMediaAsset?->uuid,
                'intro_hls_ready' => (bool) ($course->introMediaAsset?->isHlsReady()),
                'updated_at' => optional($course->updated_at)->toIso8601String(),
            ];
            $courseRows[] = $cRow;

            $courseManifest = [
                'course' => $cRow,
                'topics' => [],
            ];

            foreach ($course->topics as $topic) {
                $tData = [
                    'id' => $topic->id,
                    'title' => $topic->title,
                    'is_free' => (bool) $topic->is_free,
                    'price' => (float) ($topic->price ?? 0),
                    'lessons' => [],
                ];
                foreach ($topic->lessons as $lesson) {
                    $lRow = [
                        'id' => $lesson->id,
                        'course_id' => $course->id,
                        'topic_id' => $topic->id,
                        'topic_title' => $topic->title,
                        'title' => $lesson->title,
                        'lesson_type' => $lesson->lesson_type ?: 'video',
                        'duration_minutes' => (int) ($lesson->duration ?? 0),
                        'is_preview' => (bool) $lesson->is_preview,
                        'is_free' => (bool) $lesson->is_free,
                        'video_asset_uuid' => $lesson->videoMediaAsset?->uuid,
                        'video_hls_ready' => (bool) ($lesson->videoMediaAsset?->isHlsReady()),
                        'document_asset_uuid' => $lesson->attachmentMediaAsset?->uuid,
                    ];
                    $lessonRows[] = $lRow;
                    $tData['lessons'][] = $lRow;
                }
                $courseManifest['topics'][] = $tData;
            }

            // Export per-course sovereign manifest to RustFS Browser
            $docsDisk->put(
                "courses/course-{$course->id}/manifest.json",
                json_encode($courseManifest, JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES)
            );
        }

        $assetRows = MediaAsset::orderBy('id')->get()->map(fn (MediaAsset $a) => [
            'id' => $a->id,
            'uuid' => $a->uuid,
            'course_id' => $a->course_id,
            'lesson_id' => $a->lesson_id,
            'kind' => $a->kind,
            'original_filename' => $a->original_filename,
            'mime_type' => $a->mime_type,
            'size_bytes' => $a->size_bytes,
            'duration_seconds' => $a->duration_seconds,
            'storage_disk' => $a->storage_disk,
            'raw_bucket' => $a->raw_bucket,
            'raw_path' => $a->raw_path,
            'hls_bucket' => $a->hls_bucket,
            'hls_manifest_path' => $a->hls_manifest_path,
            'resolutions' => $a->resolutions ?? [],
            'r2_synced' => (bool) $a->r2_synced,
            'status' => $a->status,
            'created_at' => optional($a->created_at)->toIso8601String(),
        ])->all();

        $toNdjson = fn (array $rows): string => implode("\n", array_map(fn ($r) => json_encode($r, JSON_UNESCAPED_SLASHES), $rows)) . "\n";
        $toCsv = function (array $rows): string {
            if (empty($rows)) {
                return '';
            }
            $fp = fopen('php://temp', 'r+');
            fputcsv($fp, array_keys($rows[0]));
            foreach ($rows as $row) {
                fputcsv($fp, array_map(fn ($v) => is_array($v) ? json_encode($v) : (is_bool($v) ? ($v ? 'true' : 'false') : (string) $v), $row));
            }
            rewind($fp);
            $csv = stream_get_contents($fp);
            fclose($fp);
            return (string) $csv;
        };

        $docsDisk->put('catalog/courses.json', json_encode($courseRows, JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES));
        $docsDisk->put('catalog/courses.ndjson', $toNdjson($courseRows));
        $docsDisk->put('catalog/courses.csv', $toCsv($courseRows));
        $docsDisk->put('catalog/lessons.json', json_encode($lessonRows, JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES));
        $docsDisk->put('catalog/lessons.ndjson', $toNdjson($lessonRows));
        $docsDisk->put('catalog/media_assets.json', json_encode($assetRows, JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES));
        $docsDisk->put('catalog/media_assets.ndjson', $toNdjson($assetRows));

        // Also mirror clean dataset exports into `maarifazone-catalog` bucket
        try {
            $catalogDisk = $vault->buildObjectDisk('rustfs', 'maarifazone-catalog');
            $catalogDisk->put('exports/courses.ndjson', $toNdjson($courseRows));
            $catalogDisk->put('exports/courses.csv', $toCsv($courseRows));
            $catalogDisk->put('exports/lessons.ndjson', $toNdjson($lessonRows));
            $catalogDisk->put('exports/media_assets.ndjson', $toNdjson($assetRows));
        } catch (Throwable $e) {
            $this->warn('Skipped maarifazone-catalog export mirror: ' . $e->getMessage());
        }

        $this->info('Exported ' . count($courseRows) . ' courses, ' . count($lessonRows) . ' lessons, and ' . count($assetRows) . ' media assets to RustFS Browser.');
    }

    protected function mirrorCatalogManifestsToR2(MediaVaultService $vault): void
    {
        try {
            $cfg = $vault->getRuntimeConfig();
            $r2 = $vault->buildS3Client('r2');
            $rustfs = $vault->buildS3Client('rustfs');
            if (! $r2 || ! $rustfs) {
                return;
            }
            $targetBucket = $cfg['r2']['bucket_hls'] ?: 'maarifa23';
            $docsBucket = $cfg['rustfs']['bucket_docs'] ?: 'maarifazone-docs';
            $mirrored = 0;
            $lastErr = null;
            foreach (['catalog/courses.json', 'catalog/courses.ndjson', 'catalog/lessons.json', 'catalog/media_assets.json'] as $key) {
                try {
                    $obj = $rustfs->getObject(['Bucket' => $docsBucket, 'Key' => $key]);
                    $r2->putObject([
                        'Bucket' => $targetBucket,
                        'Key' => $key,
                        'Body' => (string) $obj['Body'],
                        'ContentType' => str_ends_with($key, '.json') ? 'application/json' : 'application/x-ndjson',
                        'CacheControl' => 'public, max-age=300',
                    ]);
                    $mirrored++;
                } catch (Throwable $ex) {
                    $lastErr = $ex->getMessage();
                }
            }
            if ($mirrored > 0) {
                $this->line("  + Mirrored {$mirrored} course & media catalog manifest(s) to Cloudflare R2 ({$targetBucket}/catalog/*).");
            } elseif ($lastErr) {
                $this->warn('  ! Catalog manifest R2 mirror error: ' . $lastErr);
            }
        } catch (Throwable $e) {
            $this->warn('  ! Catalog manifest R2 mirror warning: ' . $e->getMessage());
        }
    }

    /**
     * Enable Table Bucket + register Apache Iceberg Namespace & Tables in RustFS Table Catalog
     * (`http://127.0.0.1:9101/rustfs/console/table-catalog/`).
     */
    protected function syncRustFsIcebergTableCatalog(MediaVaultService $vault): void
    {
        $cfg = $vault->getRuntimeConfig();
        $endpoint = rtrim((string) $cfg['rustfs']['endpoint'], '/');
        $region = (string) ($cfg['rustfs']['region'] ?: 'us-east-1');
        $creds = new Credentials((string) $cfg['rustfs']['access_key'], (string) $cfg['rustfs']['secret_key']);
        $signer = new SignatureV4('s3', $region);
        $client = new GuzzleClient([
            'timeout' => 15,
            'http_errors' => false,
            'proxy' => '',
        ]);

        $callIceberg = function (string $method, string $path, ?array $body = null) use ($endpoint, $creds, $signer, $client): array {
            $url = $endpoint . $path;
            $payload = $body !== null ? json_encode($body, JSON_UNESCAPED_SLASHES) : '';
            $headers = [
                'Accept' => 'application/json',
                'X-Amz-Content-Sha256' => hash('sha256', $payload),
            ];
            if ($body !== null) {
                $headers['Content-Type'] = 'application/json';
            }
            $req = new Psr7Request($method, $url, $headers, $payload);
            $signed = $signer->signRequest($req, $creds);
            $res = $client->send($signed);
            return [
                'status' => $res->getStatusCode(),
                'body' => (string) $res->getBody(),
            ];
        };

        $bucket = 'maarifazone-catalog';
        $namespace = 'maarifazone_lms';

        // 1. Enable Table Bucket on `maarifazone-catalog`
        $enableRes = $callIceberg('PUT', "/iceberg/v1/buckets/{$bucket}");
        if ($enableRes['status'] >= 200 && $enableRes['status'] < 300) {
            $this->info("Enabled RustFS Iceberg Table Bucket: {$bucket}");
        } else {
            $this->warn("RustFS Table Bucket enable returned HTTP {$enableRes['status']}: " . Str::limit($enableRes['body'], 200));
            return;
        }

        // 2. Create Namespace `maarifazone_lms`
        $nsRes = $callIceberg('POST', "/iceberg/v1/{$bucket}/namespaces", [
            'namespace' => [$namespace],
            'properties' => [
                'platform' => 'Maarifazone Sovereign LMS',
                'owner' => 'WOLINET TECHNOLOGY',
                'exported_at' => now()->toIso8601String(),
                'courses_count' => (string) Course::count(),
                'lessons_count' => (string) Lesson::count(),
                'media_assets_count' => (string) MediaAsset::count(),
            ],
        ]);
        if (in_array($nsRes['status'], [200, 201, 409], true)) {
            $this->info("Registered RustFS Table Catalog Namespace: {$bucket} -> {$namespace}");
        } else {
            $this->warn("Namespace creation returned HTTP {$nsRes['status']}: " . Str::limit($nsRes['body'], 200));
        }

        // 3. Register Iceberg Tables (`courses`, `lessons`, `media_assets`)
        $tables = [
            'courses' => [
                ['id' => 1, 'name' => 'id', 'required' => true, 'type' => 'long'],
                ['id' => 2, 'name' => 'title', 'required' => true, 'type' => 'string'],
                ['id' => 3, 'name' => 'category', 'required' => false, 'type' => 'string'],
                ['id' => 4, 'name' => 'difficulty', 'required' => false, 'type' => 'string'],
                ['id' => 5, 'name' => 'pricing_model', 'required' => false, 'type' => 'string'],
                ['id' => 6, 'name' => 'regular_price', 'required' => false, 'type' => 'double'],
                ['id' => 7, 'name' => 'status', 'required' => true, 'type' => 'string'],
                ['id' => 8, 'name' => 'instructor_name', 'required' => false, 'type' => 'string'],
                ['id' => 9, 'name' => 'intro_asset_uuid', 'required' => false, 'type' => 'string'],
                ['id' => 10, 'name' => 'intro_hls_ready', 'required' => false, 'type' => 'boolean'],
            ],
            'lessons' => [
                ['id' => 1, 'name' => 'id', 'required' => true, 'type' => 'long'],
                ['id' => 2, 'name' => 'course_id', 'required' => true, 'type' => 'long'],
                ['id' => 3, 'name' => 'topic_title', 'required' => false, 'type' => 'string'],
                ['id' => 4, 'name' => 'title', 'required' => true, 'type' => 'string'],
                ['id' => 5, 'name' => 'lesson_type', 'required' => false, 'type' => 'string'],
                ['id' => 6, 'name' => 'duration_minutes', 'required' => false, 'type' => 'int'],
                ['id' => 7, 'name' => 'is_preview', 'required' => false, 'type' => 'boolean'],
                ['id' => 8, 'name' => 'video_asset_uuid', 'required' => false, 'type' => 'string'],
                ['id' => 9, 'name' => 'document_asset_uuid', 'required' => false, 'type' => 'string'],
            ],
            'media_assets' => [
                ['id' => 1, 'name' => 'id', 'required' => true, 'type' => 'long'],
                ['id' => 2, 'name' => 'uuid', 'required' => true, 'type' => 'string'],
                ['id' => 3, 'name' => 'course_id', 'required' => false, 'type' => 'long'],
                ['id' => 4, 'name' => 'lesson_id', 'required' => false, 'type' => 'long'],
                ['id' => 5, 'name' => 'kind', 'required' => true, 'type' => 'string'],
                ['id' => 6, 'name' => 'original_filename', 'required' => true, 'type' => 'string'],
                ['id' => 7, 'name' => 'size_bytes', 'required' => false, 'type' => 'long'],
                ['id' => 8, 'name' => 'hls_manifest_path', 'required' => false, 'type' => 'string'],
                ['id' => 9, 'name' => 'status', 'required' => true, 'type' => 'string'],
                ['id' => 10, 'name' => 'r2_synced', 'required' => false, 'type' => 'boolean'],
            ],
        ];

        $counts = [
            'courses' => Course::count(),
            'lessons' => Lesson::count(),
            'media_assets' => MediaAsset::count(),
        ];

        foreach ($tables as $tableName => $fields) {
            $tblRes = $callIceberg('POST', "/iceberg/v1/{$bucket}/namespaces/{$namespace}/tables", [
                'name' => $tableName,
                'schema' => [
                    'type' => 'struct',
                    'schema-id' => 0,
                    'fields' => $fields,
                ],
                'properties' => [
                    'platform' => 'Maarifazone',
                    'export_ndjson' => "s3://{$bucket}/exports/{$tableName}.ndjson",
                    'record_count' => (string) ($counts[$tableName] ?? 0),
                    'synced_at' => now()->toIso8601String(),
                ],
            ]);

            if (in_array($tblRes['status'], [200, 201, 409], true)) {
                $state = $tblRes['status'] === 409 ? 'already exists' : 'created';
                $this->info("  + Iceberg Table `{$namespace}.{$tableName}` ({$state}, {$counts[$tableName]} records)");
            } else {
                $this->warn("  ! Iceberg Table `{$namespace}.{$tableName}` returned HTTP {$tblRes['status']}: " . Str::limit($tblRes['body'], 200));
            }
        }
    }
}

