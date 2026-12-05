<?php

namespace App\Services;

use App\Models\MediaAsset;
use App\Models\User;
use Aws\S3\S3Client;
use Illuminate\Filesystem\FilesystemAdapter;
use Illuminate\Http\Request;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Facades\URL;
use Illuminate\Support\Str;
use Symfony\Component\HttpFoundation\StreamedResponse;
use Throwable;

/**
 * Sovereign Media Vault Service
 *
 * Abstracts self-hosted RustFS (Apache-2.0 S3), FFmpeg AES-128 HLS Worker,
 * optional Cloudflare R2 zero-egress edge mirroring, and private local fallback
 * behind one zero-awareness API for Maarifazone.
 *
 * @package App\Services
 * @author Renatus Bernardo
 */
class MediaVaultService
{
    public function __construct(private SettingsRepository $settings)
    {
    }

    /**
     * Resolve effective runtime configuration (DB PlatformSetting overrides .env defaults).
     */
    public function getRuntimeConfig(): array
    {
        $base = config('media', []);
        $db = [];

        try {
            $db = $this->settings->forGroup('media_vault');
        } catch (Throwable) {
            $db = [];
        }

        $pick = function (string $dbKey, mixed $fallback) use ($db) {
            if (array_key_exists($dbKey, $db) && $db[$dbKey] !== null && $db[$dbKey] !== '') {
                return $db[$dbKey];
            }
            return $fallback;
        };

        $pickBool = function (string $dbKey, bool $fallback) use ($db): bool {
            if (array_key_exists($dbKey, $db) && $db[$dbKey] !== null && $db[$dbKey] !== '') {
                return filter_var($db[$dbKey], FILTER_VALIDATE_BOOLEAN);
            }
            return $fallback;
        };

        return [
            'driver' => (string) $pick('media_storage_driver', $base['driver'] ?? 'auto'),
            'chunk_size_bytes' => (int) ($base['chunk_size_bytes'] ?? 4 * 1024 * 1024),
            'max_video_size_bytes' => (int) ($base['max_video_size_bytes'] ?? 2 * 1024 * 1024 * 1024),
            'max_document_size_bytes' => (int) ($base['max_document_size_bytes'] ?? 200 * 1024 * 1024),
            'signed_url_ttl_minutes' => (int) ($base['signed_url_ttl_minutes'] ?? 15),
            'hls_segment_ttl_minutes' => (int) ($base['hls_segment_ttl_minutes'] ?? 120),
            'rustfs' => [
                'endpoint' => rtrim((string) $pick('rustfs_endpoint', $base['rustfs']['endpoint'] ?? 'http://127.0.0.1:9000'), '/'),
                'public_endpoint' => rtrim((string) $pick('rustfs_public_endpoint', $base['rustfs']['public_endpoint'] ?? 'http://127.0.0.1:9000'), '/'),
                'console_url' => rtrim((string) $pick('rustfs_console_url', $base['rustfs']['console_url'] ?? 'http://127.0.0.1:9001'), '/'),
                'mcp_url' => rtrim((string) $pick('rustfs_mcp_url', $base['rustfs']['mcp_url'] ?? 'http://127.0.0.1:9002'), '/'),
                'region' => (string) $pick('rustfs_region', $base['rustfs']['region'] ?? 'us-east-1'),
                'access_key' => (string) $pick('rustfs_access_key', $base['rustfs']['access_key'] ?? ''),
                'secret_key' => (string) $pick('rustfs_secret_key', $base['rustfs']['secret_key'] ?? ''),
                'bucket_raw' => (string) $pick('rustfs_bucket_raw', $base['rustfs']['bucket_raw'] ?? 'maarifazone-raw'),
                'bucket_hls' => (string) $pick('rustfs_bucket_hls', $base['rustfs']['bucket_hls'] ?? 'maarifazone-hls'),
                'bucket_docs' => (string) $pick('rustfs_bucket_docs', $base['rustfs']['bucket_docs'] ?? 'maarifazone-docs'),
            ],
            'worker' => [
                'enabled' => $pickBool('media_worker_enabled', (bool) ($base['worker']['enabled'] ?? true)),
                'url' => rtrim((string) $pick('media_worker_url', $base['worker']['url'] ?? 'http://127.0.0.1:9005'), '/'),
                'token' => (string) $pick('media_worker_token', $base['worker']['token'] ?? ''),
                'webhook_secret' => (string) $pick('media_webhook_secret', $base['worker']['webhook_secret'] ?? ''),
                'webhook_url' => (string) $pick('media_webhook_url', $base['worker']['webhook_url'] ?? (rtrim((string) config('app.url'), '/') . '/api/media/webhook/transcode-complete')),
                'timeout_seconds' => (int) ($base['worker']['timeout_seconds'] ?? 15),
            ],
            'r2' => [
                'enabled' => $pickBool('r2_enabled', (bool) ($base['r2']['enabled'] ?? false)),
                'account_id' => (string) $pick('r2_account_id', $base['r2']['account_id'] ?? ''),
                'endpoint' => rtrim((string) $pick('r2_endpoint', $base['r2']['endpoint'] ?? ''), '/'),
                'public_domain' => rtrim((string) $pick('r2_public_domain', $base['r2']['public_domain'] ?? ''), '/'),
                'access_key' => (string) $pick('r2_access_key', $base['r2']['access_key'] ?? ''),
                'secret_key' => (string) $pick('r2_secret_key', $base['r2']['secret_key'] ?? ''),
                'bucket_hls' => (string) $pick('r2_bucket_hls', $base['r2']['bucket_hls'] ?? 'maarifa23'),
                'bucket_docs' => (string) $pick('r2_bucket_docs', $base['r2']['bucket_docs'] ?? 'maarifa23'),
                'catalog_uri' => rtrim((string) $pick('r2_catalog_uri', $base['r2']['catalog_uri'] ?? ''), '/'),
                'warehouse' => (string) $pick('r2_warehouse', $base['r2']['warehouse'] ?? ''),
            ],
        ];
    }

    /**
     * Check whether the AWS S3 Flysystem SDK is installed.
     */
    public function hasS3Driver(): bool
    {
        return class_exists(S3Client::class) && class_exists(\League\Flysystem\AwsS3V3\AwsS3V3Adapter::class);
    }

    /**
     * Build a dynamic Flysystem disk for RustFS or Cloudflare R2.
     */
    public function buildObjectDisk(string $provider, string $bucket): FilesystemAdapter
    {
        $cfg = $this->getRuntimeConfig();

        if ($provider === 'r2') {
            return Storage::build([
                'driver' => 's3',
                'key' => $cfg['r2']['access_key'],
                'secret' => $cfg['r2']['secret_key'],
                'region' => 'auto',
                'bucket' => $bucket,
                'endpoint' => $cfg['r2']['endpoint'],
                'use_path_style_endpoint' => true,
                'request_checksum_calculation' => 'when_required',
                'response_checksum_validation' => 'when_required',
                'http' => [
                    'connect_timeout' => 5,
                    'timeout' => 30,
                    'force_ip_resolve' => 'v4',
                ],
                'visibility' => 'private',
                'throw' => true,
            ]);
        }

        $diskConfig = [
            'driver' => 's3',
            'key' => $cfg['rustfs']['access_key'],
            'secret' => $cfg['rustfs']['secret_key'],
            'region' => $cfg['rustfs']['region'] ?: 'us-east-1',
            'bucket' => $bucket,
            'endpoint' => $cfg['rustfs']['endpoint'],
            'use_path_style_endpoint' => true,
            'request_checksum_calculation' => 'when_required',
            'response_checksum_validation' => 'when_required',
            'visibility' => 'private',
            'throw' => true,
        ];
        if ($this->isLoopbackUrl($cfg['rustfs']['endpoint'])) {
            $diskConfig['http'] = ['proxy' => ''];
        }

        return Storage::build($diskConfig);
    }

    /**
     * Build a raw Aws\S3\S3Client for presigned URLs and bucket checks.
     */
    public function buildS3Client(string $provider, bool $usePublicEndpoint = false): ?S3Client
    {
        if (! $this->hasS3Driver()) {
            return null;
        }

        $cfg = $this->getRuntimeConfig();

        if ($provider === 'r2') {
            if (! $cfg['r2']['enabled'] || empty($cfg['r2']['endpoint']) || empty($cfg['r2']['access_key'])) {
                return null;
            }
            return new S3Client([
                'version' => 'latest',
                'region' => 'auto',
                'endpoint' => $cfg['r2']['endpoint'],
                'use_path_style_endpoint' => true,
                'request_checksum_calculation' => 'when_required',
                'response_checksum_validation' => 'when_required',
                'credentials' => [
                    'key' => $cfg['r2']['access_key'],
                    'secret' => $cfg['r2']['secret_key'],
                ],
                'http' => [
                    'connect_timeout' => 5,
                    'timeout' => 15,
                    'force_ip_resolve' => 'v4',
                ],
            ]);
        }

        $endpoint = $usePublicEndpoint ? ($cfg['rustfs']['public_endpoint'] ?: $cfg['rustfs']['endpoint']) : $cfg['rustfs']['endpoint'];
        if (empty($endpoint) || empty($cfg['rustfs']['access_key'])) {
            return null;
        }

        $httpOpts = ['connect_timeout' => 3, 'timeout' => 15];
        if ($this->isLoopbackUrl($endpoint)) {
            $httpOpts['proxy'] = '';
        }

        return new S3Client([
            'version' => 'latest',
            'region' => $cfg['rustfs']['region'] ?: 'us-east-1',
            'endpoint' => $endpoint,
            'use_path_style_endpoint' => true,
            'request_checksum_calculation' => 'when_required',
            'response_checksum_validation' => 'when_required',
            'credentials' => [
                'key' => $cfg['rustfs']['access_key'],
                'secret' => $cfg['rustfs']['secret_key'],
            ],
            'http' => $httpOpts,
        ]);
    }

    /**
     * Determine whether RustFS is currently online and configured.
     */
    public function isRustFsReachable(): bool
    {
        if (! $this->hasS3Driver()) {
            return false;
        }

        $cfg = $this->getRuntimeConfig();
        if (($cfg['driver'] ?? 'auto') === 'local') {
            return false;
        }

        if (empty($cfg['rustfs']['endpoint']) || empty($cfg['rustfs']['access_key'])) {
            return false;
        }

        try {
            $client = $this->buildS3Client('rustfs');
            if (! $client) {
                return false;
            }
            $client->listBuckets();
            return true;
        } catch (Throwable) {
            return false;
        }
    }

    /**
     * Validate allowed extension and max size for an upload kind.
     */
    public function validateUploadRequest(string $kind, string $filename, int $sizeBytes): void
    {
        $ext = strtolower(pathinfo($filename, PATHINFO_EXTENSION));
        $cfg = config('media', []);

        $allowed = match ($kind) {
            MediaAsset::KIND_VIDEO, MediaAsset::KIND_INTRO_VIDEO => $cfg['allowed_video_extensions'] ?? ['mp4', 'webm', 'mov', 'm4v', 'mkv'],
            MediaAsset::KIND_PDF => $cfg['allowed_pdf_extensions'] ?? ['pdf'],
            MediaAsset::KIND_PPT => $cfg['allowed_ppt_extensions'] ?? ['ppt', 'pptx', 'odp', 'key', 'pdf'],
            default => $cfg['allowed_material_extensions'] ?? ['pdf', 'doc', 'docx', 'ppt', 'pptx', 'xls', 'xlsx', 'csv', 'txt', 'zip'],
        };

        if ($ext === '' || ! in_array($ext, $allowed, true)) {
            throw new \InvalidArgumentException("Unsupported file format (.{$ext}) for {$kind}. Allowed: " . implode(', ', $allowed));
        }

        $isVideo = in_array($kind, [MediaAsset::KIND_VIDEO, MediaAsset::KIND_INTRO_VIDEO], true);
        $maxBytes = $isVideo
            ? (int) ($cfg['max_video_size_bytes'] ?? 2 * 1024 * 1024 * 1024)
            : (int) ($cfg['max_document_size_bytes'] ?? 200 * 1024 * 1024);

        if ($sizeBytes <= 0 || $sizeBytes > $maxBytes) {
            $maxMb = (int) round($maxBytes / (1024 * 1024));
            throw new \InvalidArgumentException("File size must be between 1 byte and {$maxMb} MB.");
        }
    }

    /**
     * Step 1 of chunked upload: create pending MediaAsset & temporary upload folder.
     */
    public function initUpload(User $user, array $params): MediaAsset
    {
        $kind = (string) ($params['kind'] ?? MediaAsset::KIND_VIDEO);
        $filename = basename((string) ($params['filename'] ?? 'upload.bin'));
        $mimeType = (string) ($params['mime_type'] ?? 'application/octet-stream');
        $sizeBytes = (int) ($params['size_bytes'] ?? 0);

        $this->validateUploadRequest($kind, $filename, $sizeBytes);

        $asset = MediaAsset::create([
            'uuid' => (string) Str::uuid(),
            'course_id' => ! empty($params['course_id']) ? (int) $params['course_id'] : null,
            'lesson_id' => ! empty($params['lesson_id']) ? (int) $params['lesson_id'] : null,
            'uploaded_by' => $user->id,
            'kind' => $kind,
            'original_filename' => $filename,
            'mime_type' => $mimeType,
            'size_bytes' => $sizeBytes,
            'storage_disk' => 'media_local',
            'status' => MediaAsset::STATUS_UPLOADING,
            'metadata' => [
                'total_chunks' => (int) ($params['total_chunks'] ?? 1),
            ],
        ]);

        $tempDir = $this->getUploadTempDir($asset->uuid);
        if (! is_dir($tempDir)) {
            @mkdir($tempDir, 0755, true);
        }

        return $asset;
    }

    /**
     * Step 2 of chunked upload: persist an individual chunk safely.
     */
    public function storeChunk(MediaAsset $asset, int $chunkIndex, UploadedFile $chunkFile): array
    {
        if ($chunkIndex < 0) {
            throw new \InvalidArgumentException('Invalid chunk index.');
        }

        $tempDir = $this->getUploadTempDir($asset->uuid);
        if (! is_dir($tempDir)) {
            @mkdir($tempDir, 0755, true);
        }

        $partName = sprintf('chunk_%06d.part', $chunkIndex);
        $chunkFile->move($tempDir, $partName);

        return [
            'uuid' => $asset->uuid,
            'chunk_index' => $chunkIndex,
            'stored' => true,
        ];
    }

    /**
     * Step 3 of chunked upload: assemble chunks, store into RustFS (or media_local fallback),
     * and trigger FFmpeg AES-128 HLS transcoding or R2 edge mirroring behind the scenes.
     */
    public function completeUpload(MediaAsset $asset, int $totalChunks): MediaAsset
    {
        $tempDir = $this->getUploadTempDir($asset->uuid);
        $assembledPath = $tempDir . DIRECTORY_SEPARATOR . 'assembled.bin';

        $out = @fopen($assembledPath, 'wb');
        if (! $out) {
            throw new \RuntimeException('Failed to open temporary file for upload assembly.');
        }

        $totalWritten = 0;
        try {
            for ($i = 0; $i < $totalChunks; $i++) {
                $partPath = $tempDir . DIRECTORY_SEPARATOR . sprintf('chunk_%06d.part', $i);
                if (! is_file($partPath)) {
                    throw new \RuntimeException("Missing upload chunk #{$i}. Please retry the upload.");
                }
                $in = fopen($partPath, 'rb');
                if (! $in) {
                    throw new \RuntimeException("Failed to read upload chunk #{$i}.");
                }
                $totalWritten += (int) stream_copy_to_stream($in, $out);
                fclose($in);
            }
        } finally {
            fclose($out);
        }

        if ($totalWritten <= 0) {
            $this->cleanupTempDir($tempDir);
            throw new \RuntimeException('Uploaded file is empty.');
        }

        $ext = strtolower(pathinfo($asset->original_filename, PATHINFO_EXTENSION)) ?: 'bin';
        $safeStem = Str::slug(pathinfo($asset->original_filename, PATHINFO_FILENAME)) ?: 'media';
        $objectKey = sprintf(
            '%s/%s/%s-%s.%s',
            $asset->isVideo() ? 'videos' : 'documents',
            date('Y/m'),
            $asset->uuid,
            Str::limit($safeStem, 40, ''),
            $ext
        );

        $cfg = $this->getRuntimeConfig();
        $useRustFs = $this->shouldUseRustFs($cfg);
        $bucket = $asset->isVideo() ? $cfg['rustfs']['bucket_raw'] : $cfg['rustfs']['bucket_docs'];

        try {
            if ($useRustFs) {
                $disk = $this->buildObjectDisk('rustfs', $bucket);
                $stream = fopen($assembledPath, 'rb');
                try {
                    $disk->writeStream($objectKey, $stream, [
                        'visibility' => 'private',
                        'ContentType' => $asset->mime_type ?: 'application/octet-stream',
                    ]);
                } finally {
                    if (is_resource($stream)) {
                        fclose($stream);
                    }
                }

                $asset->storage_disk = 'rustfs';
                $asset->raw_bucket = $bucket;
                $asset->raw_path = $objectKey;
            } else {
                $localDisk = Storage::disk('media_local');
                $stream = fopen($assembledPath, 'rb');
                try {
                    $localDisk->writeStream($objectKey, $stream);
                } finally {
                    if (is_resource($stream)) {
                        fclose($stream);
                    }
                }

                $asset->storage_disk = 'media_local';
                $asset->raw_bucket = 'media_local';
                $asset->raw_path = $objectKey;
            }

            $asset->size_bytes = $totalWritten;
            $asset->error_message = null;

            if ($asset->isVideo()) {
                if ($asset->storage_disk === 'rustfs' && $this->dispatchHlsTranscode($asset, $cfg)) {
                    $asset->status = MediaAsset::STATUS_TRANSCODING;
                } else {
                    // Ready immediately via protected HTTP 206 byte-range stream
                    $asset->status = MediaAsset::STATUS_READY;
                }
            } else {
                $asset->status = MediaAsset::STATUS_READY;
                if ($asset->storage_disk === 'rustfs' && $cfg['r2']['enabled']) {
                    $this->mirrorDocumentToR2($asset, $cfg);
                }
            }

            $asset->save();
        } finally {
            $this->cleanupTempDir($tempDir);
        }

        return $asset->fresh();
    }

    /**
     * Store a direct uploaded file (used for seeders, legacy fallback, or small uploads).
     */
    public function storeDirectFile(User $user, string $localFilePath, string $originalFilename, string $kind, ?string $mimeType = null, ?int $courseId = null, ?int $lessonId = null): MediaAsset
    {
        $sizeBytes = (int) filesize($localFilePath);
        $asset = $this->initUpload($user, [
            'kind' => $kind,
            'filename' => $originalFilename,
            'mime_type' => $mimeType ?: (mime_content_type($localFilePath) ?: 'application/octet-stream'),
            'size_bytes' => $sizeBytes,
            'course_id' => $courseId,
            'lesson_id' => $lessonId,
            'total_chunks' => 1,
        ]);

        $tempDir = $this->getUploadTempDir($asset->uuid);
        copy($localFilePath, $tempDir . DIRECTORY_SEPARATOR . 'chunk_000000.part');

        return $this->completeUpload($asset, 1);
    }

    /**
     * Trigger the FFmpeg AES-128 Adaptive HLS Worker for a raw video stored in RustFS.
     */
    public function dispatchHlsTranscode(MediaAsset $asset, ?array $cfg = null): bool
    {
        $cfg = $cfg ?: $this->getRuntimeConfig();
        if (empty($cfg['worker']['enabled']) || empty($cfg['worker']['url'])) {
            return false;
        }

        try {
            $secretHeader = ($cfg['worker']['webhook_secret'] ?? '') ?: ($cfg['worker']['token'] ?? '');
            $http = Http::timeout($cfg['worker']['timeout_seconds'] ?? 15)
                ->withHeaders([
                    'Authorization' => 'Bearer ' . $secretHeader,
                    'X-Media-Worker-Secret' => $secretHeader,
                    'Accept' => 'application/json',
                ]);
            if ($this->isLoopbackUrl($cfg['worker']['url'])) {
                $http = $http->withOptions(['proxy' => '']);
            }
            $response = $http->post($cfg['worker']['url'] . '/transcode', [
                    'asset_uuid' => $asset->uuid,
                    'raw_bucket' => $asset->raw_bucket ?: $cfg['rustfs']['bucket_raw'],
                    'raw_key' => $asset->raw_path,
                    'hls_bucket' => $cfg['rustfs']['bucket_hls'],
                    'hls_prefix' => 'hls/' . $asset->uuid,
                    'r2_bucket' => $cfg['r2']['bucket_hls'] ?: 'maarifa23',
                    'webhook_url' => $cfg['worker']['webhook_url'],
                ]);

            if ($response->successful()) {
                return true;
            }

            Log::warning('MediaVault FFmpeg worker rejected transcode job', [
                'asset_uuid' => $asset->uuid,
                'status' => $response->status(),
                'body' => $response->body(),
            ]);
            return false;
        } catch (Throwable $e) {
            Log::info('MediaVault FFmpeg worker unreachable; falling back to protected MP4 stream', [
                'asset_uuid' => $asset->uuid,
                'error' => $e->getMessage(),
            ]);
            return false;
        }
    }

    /**
     * Mirror a private document stored in RustFS to Cloudflare R2 edge.
     */
    public function mirrorDocumentToR2(MediaAsset $asset, ?array $cfg = null): bool
    {
        $cfg = $cfg ?: $this->getRuntimeConfig();
        if (empty($cfg['r2']['enabled']) || empty($cfg['r2']['endpoint']) || empty($cfg['r2']['access_key'])) {
            return false;
        }

        try {
            if ($asset->storage_disk === 'rustfs' && ! empty($asset->raw_path)) {
                $sourceBucket = $asset->raw_bucket ?: $cfg['rustfs']['bucket_docs'];
                $targetBucket = $cfg['r2']['bucket_docs'] ?: ($cfg['r2']['bucket_hls'] ?: 'maarifa23');

                // 1) Try FFmpeg/R2 worker direct S3-to-S3 copy first (consistent Node AWS SDK v3 R2 path)
                if (! empty($cfg['worker']['url'])) {
                    try {
                        $secretHeader = ($cfg['worker']['webhook_secret'] ?? '') ?: ($cfg['worker']['token'] ?? '');
                        $http = Http::timeout(30)->withHeaders([
                            'Authorization' => 'Bearer ' . $secretHeader,
                            'X-Media-Worker-Secret' => $secretHeader,
                            'Accept' => 'application/json',
                        ]);
                        if ($this->isLoopbackUrl($cfg['worker']['url'])) {
                            $http = $http->withOptions(['proxy' => '']);
                        }
                        $resp = $http->post($cfg['worker']['url'] . '/sync-r2', [
                            'source_bucket' => $sourceBucket,
                            'source_key' => $asset->raw_path,
                            'target_bucket' => $targetBucket,
                            'target_key' => $asset->raw_path,
                        ]);
                        if ($resp->successful() && ! empty($resp->json('synced'))) {
                            $asset->r2_synced = true;
                            $asset->r2_bucket = $targetBucket;
                            $asset->r2_path = $asset->raw_path;
                            $asset->r2_synced_at = now();
                            $asset->save();
                            return true;
                        }
                    } catch (Throwable) {
                        // fall back to direct PHP S3 client below
                    }
                }

                // 2) Direct PHP S3 fallback (with R2-compatible when_required checksum config)
                $rustfs = $this->buildS3Client('rustfs');
                $r2 = $this->buildS3Client('r2');
                if ($rustfs && $r2) {
                    $obj = $rustfs->getObject([
                        'Bucket' => $sourceBucket,
                        'Key' => $asset->raw_path,
                    ]);
                    $r2->putObject([
                        'Bucket' => $targetBucket,
                        'Key' => $asset->raw_path,
                        'Body' => (string) $obj['Body'],
                        'ContentType' => $asset->mime_type ?: 'application/octet-stream',
                        'CacheControl' => 'private, max-age=300',
                    ]);
                    $asset->r2_synced = true;
                    $asset->r2_bucket = $targetBucket;
                    $asset->r2_path = $asset->raw_path;
                    $asset->r2_synced_at = now();
                    $asset->save();
                    return true;
                }
            }
        } catch (Throwable $e) {
            Log::warning('MediaVault R2 document mirror failed', [
                'asset_uuid' => $asset->uuid,
                'error' => $e->getMessage(),
            ]);
        }

        return false;
    }

    /**
     * Fetch and rewrite the master HLS playlist (.m3u8) so variant playlists route
     * through Maarifazone's enrollment-protected endpoint.
     */
    public function getRewrittenMasterPlaylist(MediaAsset $asset, string $variantRouteName = 'media.hls.variant'): string
    {
        $raw = $this->readHlsObject($asset, (string) $asset->hls_manifest_path);
        $lines = preg_split('/\r\n|\r|\n/', $raw);
        $rewritten = [];

        foreach ($lines as $line) {
            $trimmed = trim($line);
            if ($trimmed !== '' && ! str_starts_with($trimmed, '#') && str_ends_with($trimmed, '.m3u8')) {
                // Example: "720p/index.m3u8" -> quality "720p"
                $quality = trim(dirname($trimmed), './');
                if ($quality === '' || $quality === '.') {
                    $quality = 'default';
                }
                $rewritten[] = route($variantRouteName, [
                    'uuid' => $asset->uuid,
                    'quality' => $quality,
                ]);
            } else {
                $rewritten[] = $line;
            }
        }

        return implode("\n", $rewritten) . "\n";
    }

    /**
     * Fetch and rewrite a variant HLS playlist (360p/480p/720p) with:
     * 1) Authenticated AES-128 key endpoint URL (replacing KEY_URI_PLACEHOLDER)
     * 2) Presigned R2 URLs (when R2 edge mirror is active) or authenticated segment proxy URLs.
     */
    public function getRewrittenVariantPlaylist(
        MediaAsset $asset,
        string $quality,
        string $keyRouteName = 'media.hls.key',
        string $segmentRouteName = 'media.hls.segment'
    ): string {
        $safeQuality = preg_replace('/[^a-zA-Z0-9_-]/', '', $quality);
        $baseDir = trim(dirname((string) $asset->hls_manifest_path), './');
        $variantKey = $baseDir . '/' . $safeQuality . '/index.m3u8';

        $raw = $this->readHlsObject($asset, $variantKey);
        $keyUrl = route($keyRouteName, ['uuid' => $asset->uuid]);
        $raw = str_replace('KEY_URI_PLACEHOLDER', $keyUrl, $raw);

        $cfg = $this->getRuntimeConfig();
        $r2Active = $asset->r2_synced && ! empty($cfg['r2']['enabled']);
        $r2PublicDomain = $r2Active ? rtrim((string) ($cfg['r2']['public_domain'] ?? ''), '/') : '';
        $useDirectR2Presign = $r2Active && $r2PublicDomain === '' && ! empty($cfg['r2']['endpoint']);
        $r2Client = $useDirectR2Presign ? $this->buildS3Client('r2', true) : null;
        $ttlMinutes = max(15, (int) ($cfg['hls_segment_ttl_minutes'] ?? 120));

        $lines = preg_split('/\r\n|\r|\n/', $raw);
        $rewritten = [];

        foreach ($lines as $line) {
            $trimmed = trim($line);
            if ($trimmed !== '' && ! str_starts_with($trimmed, '#') && str_ends_with($trimmed, '.ts')) {
                $segmentName = basename($trimmed);
                $segmentObjectKey = $baseDir . '/' . $safeQuality . '/' . $segmentName;
                if ($r2PublicDomain !== '') {
                    // Encrypted AES-128 .ts chunks served from Cloudflare global edge (100% CDN Cache HIT, $0 egress).
                    // Unplayable without enrollment-gated /media/{uuid}/key decryption endpoint.
                    $rewritten[] = $r2PublicDomain . '/' . ltrim($segmentObjectKey, '/');
                } elseif ($r2Client && ! empty($asset->r2_bucket)) {
                    $cmd = $r2Client->getCommand('GetObject', [
                        'Bucket' => $asset->r2_bucket,
                        'Key' => $segmentObjectKey,
                    ]);
                    $presigned = (string) $r2Client->createPresignedRequest($cmd, "+{$ttlMinutes} minutes")->getUri();
                    $rewritten[] = $presigned;
                } else {
                    $rewritten[] = route($segmentRouteName, [
                        'uuid' => $asset->uuid,
                        'quality' => $safeQuality,
                        'segment' => $segmentName,
                    ]);
                }
            } else {
                $rewritten[] = $line;
            }
        }

        return implode("\n", $rewritten) . "\n";
    }

    /**
     * Stream an encrypted .ts HLS segment cleanly through Laravel when R2 is not configured.
     */
    public function streamHlsSegment(MediaAsset $asset, string $quality, string $segment): StreamedResponse
    {
        $safeQuality = preg_replace('/[^a-zA-Z0-9_-]/', '', $quality);
        $safeSegment = basename($segment);
        if (! preg_match('/^[a-zA-Z0-9._-]+\.ts$/', $safeSegment)) {
            abort(404);
        }

        $baseDir = trim(dirname((string) $asset->hls_manifest_path), './');
        $key = $baseDir . '/' . $safeQuality . '/' . $safeSegment;
        $disk = $this->resolveHlsDisk($asset);

        if (! $disk->exists($key)) {
            abort(404);
        }

        return response()->stream(function () use ($disk, $key) {
            $stream = $disk->readStream($key);
            if (is_resource($stream)) {
                fpassthru($stream);
                fclose($stream);
            }
        }, 200, [
            'Content-Type' => 'video/mp2t',
            'Cache-Control' => 'private, max-age=3600',
            'X-Content-Type-Options' => 'nosniff',
        ]);
    }

    /**
     * Return raw 16-byte binary AES-128 decryption key for an HLS video asset.
     */
    public function getRawDecryptionKey(MediaAsset $asset): ?string
    {
        $hex = $asset->hls_key_encrypted;
        if (! is_string($hex) || strlen($hex) !== 32 || ! ctype_xdigit($hex)) {
            return null;
        }
        $bin = @hex2bin($hex);
        return ($bin !== false && strlen($bin) === 16) ? $bin : null;
    }

    /**
     * Stream raw MP4/WebM video with HTTP 206 Partial Content Range support
     * (used as fallback while transcoding or when running in private local disk mode).
     */
    public function streamRawVideo(MediaAsset $asset, Request $request): StreamedResponse
    {
        $mimeType = $asset->mime_type ?: 'video/mp4';

        if ($asset->storage_disk === 'media_local') {
            $fullPath = Storage::disk('media_local')->path((string) $asset->raw_path);
            if (! is_file($fullPath)) {
                abort(404, 'Video asset not found.');
            }
            return $this->streamLocalFileWithRanges($fullPath, $mimeType, $request);
        }

        $cfg = $this->getRuntimeConfig();
        $disk = $this->buildObjectDisk('rustfs', $asset->raw_bucket ?: $cfg['rustfs']['bucket_raw']);
        if (! $disk->exists((string) $asset->raw_path)) {
            abort(404, 'Video asset not found in vault.');
        }

        $size = (int) ($asset->size_bytes ?: $disk->size((string) $asset->raw_path));
        $start = 0;
        $end = max(0, $size - 1);
        $status = 200;
        $rangeHeader = $request->header('Range');

        if ($rangeHeader && preg_match('/bytes=(\d*)-(\d*)/i', $rangeHeader, $matches)) {
            $reqStart = $matches[1] !== '' ? (int) $matches[1] : 0;
            $reqEnd = $matches[2] !== '' ? (int) $matches[2] : $end;
            if ($reqStart <= $reqEnd && $reqStart < $size) {
                $start = $reqStart;
                $end = min($reqEnd, $size - 1);
                $status = 206;
            }
        }

        $length = ($end - $start) + 1;

        $client = $this->buildS3Client('rustfs');
        if ($client) {
            $params = [
                'Bucket' => $asset->raw_bucket ?: $cfg['rustfs']['bucket_raw'],
                'Key' => (string) $asset->raw_path,
            ];
            if ($status === 206) {
                $params['Range'] = "bytes={$start}-{$end}";
            }
            $result = $client->getObject($params);
            $body = $result['Body'];

            $headers = [
                'Content-Type' => $mimeType,
                'Content-Length' => (string) $length,
                'Accept-Ranges' => 'bytes',
                'Cache-Control' => 'private, max-age=600',
                'X-Content-Type-Options' => 'nosniff',
            ];
            if ($status === 206) {
                $headers['Content-Range'] = "bytes {$start}-{$end}/{$size}";
            }

            return response()->stream(function () use ($body) {
                while (! $body->eof()) {
                    echo $body->read(1024 * 64);
                    if (ob_get_level() > 0) {
                        @ob_flush();
                    }
                    flush();
                }
            }, $status, $headers);
        }

        return response()->stream(function () use ($disk, $asset) {
            $stream = $disk->readStream((string) $asset->raw_path);
            if (is_resource($stream)) {
                fpassthru($stream);
                fclose($stream);
            }
        }, 200, [
            'Content-Type' => $mimeType,
            'Content-Length' => (string) $size,
            'Cache-Control' => 'private, max-age=600',
        ]);
    }

    /**
     * Stream a private document (PDF, PPT, learning material) inline or as download.
     */
    public function streamDocument(MediaAsset $asset, bool $forceDownload = false): StreamedResponse
    {
        $cfg = $this->getRuntimeConfig();
        $mimeType = $asset->mime_type ?: 'application/octet-stream';
        $ext = strtolower(pathinfo($asset->original_filename, PATHINFO_EXTENSION));
        if ($ext === 'pdf') {
            $mimeType = 'application/pdf';
        }

        $dispositionType = ($forceDownload || $ext !== 'pdf') ? 'attachment' : 'inline';
        $safeFilename = str_replace(['"', "\r", "\n"], '', $asset->original_filename ?: ('document.' . ($ext ?: 'bin')));

        if ($asset->r2_synced && ! empty($cfg['r2']['enabled']) && ! empty($asset->r2_path)) {
            $disk = $this->buildObjectDisk('r2', $asset->r2_bucket ?: $cfg['r2']['bucket_docs']);
            $path = (string) $asset->r2_path;
        } elseif ($asset->storage_disk === 'rustfs') {
            $disk = $this->buildObjectDisk('rustfs', $asset->raw_bucket ?: $cfg['rustfs']['bucket_docs']);
            $path = (string) $asset->raw_path;
        } else {
            $disk = Storage::disk('media_local');
            $path = (string) $asset->raw_path;
        }

        if (! $disk->exists($path)) {
            abort(404, 'Requested learning material could not be found.');
        }

        $headers = [
            'Content-Type' => $mimeType,
            'Content-Disposition' => "{$dispositionType}; filename=\"{$safeFilename}\"",
            'Cache-Control' => 'private, max-age=300',
            'X-Content-Type-Options' => 'nosniff',
        ];
        if ($asset->size_bytes > 0) {
            $headers['Content-Length'] = (string) $asset->size_bytes;
        }

        return response()->stream(function () use ($disk, $path) {
            $stream = $disk->readStream($path);
            if (is_resource($stream)) {
                fpassthru($stream);
                fclose($stream);
            }
        }, 200, $headers);
    }

    /**
     * Delete a MediaAsset and its stored objects safely.
     */
    public function deleteAsset(MediaAsset $asset): void
    {
        $cfg = $this->getRuntimeConfig();

        try {
            if ($asset->storage_disk === 'media_local' && $asset->raw_path) {
                Storage::disk('media_local')->delete($asset->raw_path);
            } elseif ($asset->storage_disk === 'rustfs') {
                if ($asset->raw_path && $asset->raw_bucket) {
                    $this->buildObjectDisk('rustfs', $asset->raw_bucket)->delete($asset->raw_path);
                }
                if ($asset->hls_manifest_path && $asset->hls_bucket) {
                    $prefix = trim(dirname($asset->hls_manifest_path), './');
                    if ($prefix !== '') {
                        $this->buildObjectDisk('rustfs', $asset->hls_bucket)->deleteDirectory($prefix);
                    }
                }
            }

            if ($asset->r2_synced && ! empty($cfg['r2']['enabled']) && $asset->r2_bucket && $asset->r2_path) {
                $r2Disk = $this->buildObjectDisk('r2', $asset->r2_bucket);
                if ($asset->isVideo()) {
                    $prefix = trim(dirname($asset->r2_path), './');
                    if ($prefix !== '') {
                        $r2Disk->deleteDirectory($prefix);
                    }
                } else {
                    $r2Disk->delete($asset->r2_path);
                }
            }
        } catch (Throwable $e) {
            Log::warning('MediaVault failed to remove remote objects during delete', [
                'asset_uuid' => $asset->uuid,
                'error' => $e->getMessage(),
            ]);
        }

        $asset->delete();
    }

    /**
     * Health & observability summary for Super Admin (/admin/settings/media).
     */
    public function checkHealth(): array
    {
        $cfg = $this->getRuntimeConfig();

        $rustfsOk = false;
        $rustfsBuckets = [];
        $rustfsError = null;
        if ($this->hasS3Driver() && ! empty($cfg['rustfs']['endpoint'])) {
            try {
                $client = $this->buildS3Client('rustfs');
                if ($client) {
                    $res = $client->listBuckets();
                    $rustfsBuckets = collect($res['Buckets'] ?? [])->pluck('Name')->all();
                    $rustfsOk = true;
                }
            } catch (Throwable $e) {
                $rustfsError = $e->getMessage();
            }
        } else {
            $rustfsError = $this->hasS3Driver() ? 'Endpoint not configured' : 'AWS S3 Flysystem package not installed';
        }

        $workerOk = false;
        $workerInfo = null;
        $workerError = null;
        if (! empty($cfg['worker']['enabled']) && ! empty($cfg['worker']['url'])) {
            try {
                $http = Http::timeout(4);
                if ($this->isLoopbackUrl($cfg['worker']['url'])) {
                    $http = $http->withOptions(['proxy' => '']);
                }
                $resp = $http->get($cfg['worker']['url'] . '/health');
                if ($resp->successful()) {
                    $workerOk = true;
                    $workerInfo = $resp->json();
                } else {
                    $workerError = 'HTTP ' . $resp->status();
                }
            } catch (Throwable $e) {
                $workerError = $e->getMessage();
            }
        }

        $r2Ok = false;
        $r2Error = null;
        if (! empty($cfg['r2']['enabled'])) {
            try {
                $r2Client = $this->buildS3Client('r2');
                if ($r2Client) {
                    // Use ListObjectsV2 (MaxKeys=1) so both Object Read&Write and Admin R2 tokens pass cleanly
                    $r2Client->listObjectsV2([
                        'Bucket' => $cfg['r2']['bucket_hls'] ?: 'maarifa23',
                        'MaxKeys' => 1,
                    ]);
                    $r2Ok = true;
                } else {
                    $r2Error = 'Incomplete R2 credentials';
                }
            } catch (Throwable $e) {
                $r2Error = $e->getMessage();
            }
        }

        $mcpOk = false;
        if (! empty($cfg['rustfs']['mcp_url'])) {
            try {
                $http = Http::timeout(2);
                if ($this->isLoopbackUrl($cfg['rustfs']['mcp_url'])) {
                    $http = $http->withOptions(['proxy' => '']);
                }
                $resp = $http->get($cfg['rustfs']['mcp_url']);
                $mcpOk = $resp->status() < 500;
            } catch (Throwable) {
                $mcpOk = false;
            }
        }

        $stats = [
            'total_assets' => MediaAsset::count(),
            'videos' => MediaAsset::whereIn('kind', [MediaAsset::KIND_VIDEO, MediaAsset::KIND_INTRO_VIDEO])->count(),
            'hls_ready' => MediaAsset::whereNotNull('hls_manifest_path')->where('status', MediaAsset::STATUS_READY)->count(),
            'transcoding' => MediaAsset::where('status', MediaAsset::STATUS_TRANSCODING)->count(),
            'documents' => MediaAsset::whereNotIn('kind', [MediaAsset::KIND_VIDEO, MediaAsset::KIND_INTRO_VIDEO])->count(),
            'r2_synced' => MediaAsset::where('r2_synced', true)->count(),
            'total_bytes' => (int) MediaAsset::sum('size_bytes'),
        ];

        return [
            'driver' => $cfg['driver'],
            's3_sdk_installed' => $this->hasS3Driver(),
            'rustfs' => [
                'ok' => $rustfsOk,
                'endpoint' => $cfg['rustfs']['endpoint'],
                'console_url' => $cfg['rustfs']['console_url'],
                'buckets' => $rustfsBuckets,
                'error' => $rustfsError,
            ],
            'worker' => [
                'enabled' => (bool) $cfg['worker']['enabled'],
                'ok' => $workerOk,
                'url' => $cfg['worker']['url'],
                'info' => $workerInfo,
                'error' => $workerError,
            ],
            'r2' => [
                'enabled' => (bool) $cfg['r2']['enabled'],
                'ok' => $r2Ok,
                'endpoint' => $cfg['r2']['endpoint'],
                'bucket' => $cfg['r2']['bucket_hls'],
                'public_domain' => $cfg['r2']['public_domain'],
                'catalog_uri' => $cfg['r2']['catalog_uri'],
                'error' => $r2Error,
            ],
            'mcp' => [
                'ok' => $mcpOk,
                'url' => $cfg['rustfs']['mcp_url'],
            ],
            'stats' => $stats,
        ];
    }

    /**
     * Trigger R2 replication on all eligible ready assets not yet synced.
     * Supports worker-accelerated prefix copy with automatic PHP S3 fallback.
     */
    public function syncPendingToR2(int $limit = 100): array
    {
        $cfg = $this->getRuntimeConfig();
        if (empty($cfg['r2']['enabled'])) {
            return ['synced' => 0, 'failed' => 0, 'message' => 'Cloudflare R2 mirroring is currently disabled.'];
        }

        $assets = MediaAsset::where('status', MediaAsset::STATUS_READY)
            ->where('storage_disk', 'rustfs')
            ->where('r2_synced', false)
            ->limit($limit)
            ->get();

        $synced = 0;
        $failed = 0;
        $secretHeader = ($cfg['worker']['webhook_secret'] ?? '') ?: ($cfg['worker']['token'] ?? '');

        foreach ($assets as $asset) {
            if ($asset->isVideo() && $asset->hls_manifest_path) {
                $sourceBucket = $asset->hls_bucket ?: $cfg['rustfs']['bucket_hls'];
                $targetBucket = $cfg['r2']['bucket_hls'] ?: 'maarifa23';
                $prefix = trim(dirname($asset->hls_manifest_path), './');
                $copied = false;

                // 1) Try FFmpeg worker fast concurrent prefix copy
                if (! empty($cfg['worker']['url'])) {
                    try {
                        $http = Http::timeout(60)->withHeaders([
                            'Authorization' => 'Bearer ' . $secretHeader,
                            'X-Media-Worker-Secret' => $secretHeader,
                            'Accept' => 'application/json',
                        ]);
                        if ($this->isLoopbackUrl($cfg['worker']['url'])) {
                            $http = $http->withOptions(['proxy' => '']);
                        }
                        $resp = $http->post($cfg['worker']['url'] . '/sync-r2', [
                            'source_bucket' => $sourceBucket,
                            'prefix' => $prefix,
                            'target_bucket' => $targetBucket,
                        ]);
                        if ($resp->successful() && ! empty($resp->json('synced'))) {
                            $copied = true;
                        }
                    } catch (Throwable) {
                        $copied = false;
                    }
                }

                // 2) Direct PHP S3 prefix mirror fallback (works even if worker image is older)
                if (! $copied) {
                    $copied = $this->mirrorHlsPrefixDirectlyToR2($sourceBucket, $prefix, $targetBucket);
                }

                if ($copied) {
                    $asset->update([
                        'r2_synced' => true,
                        'r2_bucket' => $targetBucket,
                        'r2_path' => $asset->hls_manifest_path,
                        'r2_synced_at' => now(),
                    ]);
                    $synced++;
                } else {
                    $failed++;
                }
            } else {
                if ($this->mirrorDocumentToR2($asset, $cfg)) {
                    $synced++;
                } else {
                    $failed++;
                }
            }
        }

        return [
            'synced' => $synced,
            'failed' => $failed,
            'message' => "Synced {$synced} asset(s) to Cloudflare R2" . ($failed > 0 ? " ({$failed} failed)." : '.'),
        ];
    }

    /**
     * Directly mirror an entire RustFS HLS directory prefix to Cloudflare R2 with immutable CDN headers.
     */
    public function mirrorHlsPrefixDirectlyToR2(string $sourceBucket, string $prefix, string $targetBucket): bool
    {
        try {
            $rustfs = $this->buildS3Client('rustfs');
            $r2 = $this->buildS3Client('r2');
            if (! $rustfs || ! $r2) {
                return false;
            }

            $cleanPrefix = rtrim($prefix, '/') . '/';
            $token = null;
            $count = 0;

            do {
                $params = ['Bucket' => $sourceBucket, 'Prefix' => $cleanPrefix];
                if ($token) {
                    $params['ContinuationToken'] = $token;
                }
                $listed = $rustfs->listObjectsV2($params);
                foreach ($listed['Contents'] ?? [] as $item) {
                    $key = (string) ($item['Key'] ?? '');
                    if ($key === '') {
                        continue;
                    }
                    $obj = $rustfs->getObject(['Bucket' => $sourceBucket, 'Key' => $key]);
                    $isTs = str_ends_with($key, '.ts');
                    $isM3u8 = str_ends_with($key, '.m3u8');
                    $r2->putObject([
                        'Bucket' => $targetBucket,
                        'Key' => $key,
                        'Body' => (string) $obj['Body'],
                        'ContentType' => $isTs ? 'video/MP2T' : ($isM3u8 ? 'application/vnd.apple.mpegurl' : ($obj['ContentType'] ?? 'application/octet-stream')),
                        'CacheControl' => $isTs ? 'public, max-age=31536000, immutable' : 'public, max-age=60',
                    ]);
                    $count++;
                }
                $token = ! empty($listed['IsTruncated']) ? ($listed['NextContinuationToken'] ?? null) : null;
            } while ($token);

            return $count > 0;
        } catch (Throwable $e) {
            Log::warning('MediaVault direct R2 HLS prefix mirror failed', [
                'prefix' => $prefix,
                'error' => $e->getMessage(),
            ]);
            return false;
        }
    }

    /**
     * Configure browser-safe CORS policy on the Cloudflare R2 bucket for zero-latency HLS playback.
     */
    public function configureR2Cors(array $allowedOrigins = []): bool
    {
        $cfg = $this->getRuntimeConfig();
        if (empty($cfg['r2']['enabled'])) {
            return false;
        }
        $r2 = $this->buildS3Client('r2');
        if (! $r2) {
            return false;
        }

        $appOrigin = rtrim((string) config('app.url', 'https://maarifa23.com'), '/');
        $parsedApp = parse_url($appOrigin);
        $baseOrigin = isset($parsedApp['scheme'], $parsedApp['host'])
            ? $parsedApp['scheme'] . '://' . $parsedApp['host'] . (isset($parsedApp['port']) ? ':' . $parsedApp['port'] : '')
            : 'https://maarifa23.com';

        $origins = array_values(array_unique(array_filter(array_merge([
            $baseOrigin,
            'https://maarifa23.com',
            'https://www.maarifa23.com',
            'https://media-console.maarifa23.com',
            'http://localhost',
            'http://127.0.0.1',
        ], $allowedOrigins))));

        try {
            $r2->putBucketCors([
                'Bucket' => $cfg['r2']['bucket_hls'] ?: 'maarifa23',
                'CORSConfiguration' => [
                    'CORSRules' => [[
                        'AllowedOrigins' => $origins,
                        'AllowedMethods' => ['GET', 'HEAD', 'PUT'],
                        'AllowedHeaders' => ['*'],
                        'ExposeHeaders' => ['ETag', 'Content-Length', 'Content-Range', 'Accept-Ranges'],
                        'MaxAgeSeconds' => 86400,
                    ]],
                ],
            ]);
            return true;
        } catch (Throwable $e) {
            Log::warning('MediaVault R2 CORS update failed', ['error' => $e->getMessage()]);
            return false;
        }
    }

    /**
     * Verify HMAC-SHA256 webhook signature from the FFmpeg worker.
     */
    public function verifyWebhookSignature(string $rawBody, ?string $signatureHeader): bool
    {
        $cfg = $this->getRuntimeConfig();
        $secret = (string) ($cfg['worker']['webhook_secret'] ?? '');
        if ($secret === '' || ! $signatureHeader) {
            return false;
        }
        $expected = hash_hmac('sha256', $rawBody, $secret);
        return hash_equals($expected, trim($signatureHeader));
    }

    protected function shouldUseRustFs(array $cfg): bool
    {
        if (! $this->hasS3Driver()) {
            return false;
        }

        $driver = $cfg['driver'] ?? 'auto';
        if ($driver === 'local') {
            return false;
        }

        if ($driver === 'rustfs' || $driver === 'rustfs_r2') {
            return $this->isRustFsReachable();
        }

        // 'auto' mode: use RustFS whenever reachable, seamlessly fall back to private local disk
        return $this->isRustFsReachable();
    }

    protected function resolveHlsDisk(MediaAsset $asset): FilesystemAdapter
    {
        $cfg = $this->getRuntimeConfig();
        if ($asset->r2_synced && ! empty($cfg['r2']['enabled']) && ! empty($asset->r2_bucket)) {
            return $this->buildObjectDisk('r2', $asset->r2_bucket);
        }
        if ($asset->storage_disk === 'rustfs' || ! empty($asset->hls_bucket)) {
            return $this->buildObjectDisk('rustfs', $asset->hls_bucket ?: $cfg['rustfs']['bucket_hls']);
        }
        return Storage::disk('media_local');
    }

    protected function readHlsObject(MediaAsset $asset, string $key): string
    {
        $disk = $this->resolveHlsDisk($asset);
        if (! $disk->exists($key)) {
            abort(404, 'HLS playlist not found.');
        }
        return (string) $disk->get($key);
    }

    protected function streamLocalFileWithRanges(string $fullPath, string $mimeType, Request $request): StreamedResponse
    {
        $size = (int) filesize($fullPath);
        $start = 0;
        $end = max(0, $size - 1);
        $status = 200;

        $rangeHeader = $request->header('Range');
        if ($rangeHeader && preg_match('/bytes=(\d*)-(\d*)/i', $rangeHeader, $matches)) {
            $reqStart = $matches[1] !== '' ? (int) $matches[1] : 0;
            $reqEnd = $matches[2] !== '' ? (int) $matches[2] : $end;
            if ($reqStart <= $reqEnd && $reqStart < $size) {
                $start = $reqStart;
                $end = min($reqEnd, $size - 1);
                $status = 206;
            }
        }

        $length = ($end - $start) + 1;
        $headers = [
            'Content-Type' => $mimeType,
            'Content-Length' => (string) $length,
            'Accept-Ranges' => 'bytes',
            'Cache-Control' => 'private, max-age=600',
            'X-Content-Type-Options' => 'nosniff',
        ];
        if ($status === 206) {
            $headers['Content-Range'] = "bytes {$start}-{$end}/{$size}";
        }

        return response()->stream(function () use ($fullPath, $start, $length) {
            $fp = fopen($fullPath, 'rb');
            if (! $fp) {
                return;
            }
            fseek($fp, $start);
            $remaining = $length;
            while ($remaining > 0 && ! feof($fp)) {
                $chunk = fread($fp, min(1024 * 64, $remaining));
                if ($chunk === false) {
                    break;
                }
                echo $chunk;
                $remaining -= strlen($chunk);
                if (ob_get_level() > 0) {
                    @ob_flush();
                }
                flush();
            }
            fclose($fp);
        }, $status, $headers);
    }

    protected function isLoopbackUrl(?string $url): bool
    {
        if (! $url) {
            return false;
        }
        $host = strtolower((string) parse_url($url, PHP_URL_HOST));
        return in_array($host, ['127.0.0.1', 'localhost', '::1'], true);
    }

    protected function getUploadTempDir(string $uuid): string
    {
        return storage_path('app/private/media-uploads/' . preg_replace('/[^a-zA-Z0-9-]/', '', $uuid));
    }

    protected function cleanupTempDir(string $dir): void
    {
        if (! is_dir($dir)) {
            return;
        }
        foreach (scandir($dir) ?: [] as $entry) {
            if ($entry === '.' || $entry === '..') {
                continue;
            }
            @unlink($dir . DIRECTORY_SEPARATOR . $entry);
        }
        @rmdir($dir);
    }
}
