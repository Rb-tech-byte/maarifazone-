<?php

namespace Tests\Feature;

use App\Models\Course;
use App\Models\CourseTopic;
use App\Models\Enrollment;
use App\Models\Lesson;
use App\Models\MediaAsset;
use App\Models\User;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Facades\URL;
use Tests\TestCase;

class SovereignMediaVaultTest extends TestCase
{
    use DatabaseTransactions;

    protected function setUp(): void
    {
        parent::setUp();
        URL::forceRootUrl('http://localhost');
        // Use deterministic local private vault in automated tests (no external Docker dependency required)
        config(['media.driver' => 'local', 'media.worker.enabled' => false, 'media.worker.webhook_secret' => 'test_webhook_secret_2026']);
    }

    public function test_admin_can_chunk_upload_pdf_and_storage_internals_are_hidden(): void
    {
        Storage::fake('media_local');

        $admin = User::factory()->create(['role' => 'admin', 'is_approved' => true, 'password_changed_at' => now()]);

        $pdfBytes = "%PDF-1.4\n1 0 obj << /Type /Catalog >> endobj\n%%EOF\n";
        $chunk0 = substr($pdfBytes, 0, 20);
        $chunk1 = substr($pdfBytes, 20);

        $initRes = $this->actingAs($admin)->postJson(route('media.upload.init'), [
            'kind' => 'pdf',
            'filename' => 'lecture-notes.pdf',
            'mime_type' => 'application/pdf',
            'size_bytes' => strlen($pdfBytes),
            'total_chunks' => 2,
        ]);

        $initRes->assertStatus(201)
            ->assertJsonPath('success', true)
            ->assertJsonPath('asset.original_filename', 'lecture-notes.pdf')
            ->assertJsonMissingPath('asset.storage_disk')
            ->assertJsonMissingPath('asset.raw_bucket')
            ->assertJsonMissingPath('asset.raw_path');

        $uuid = $initRes->json('asset.uuid');

        $this->actingAs($admin)->post(route('media.upload.chunk'), [
            'uuid' => $uuid,
            'chunk_index' => 0,
            'chunk' => UploadedFile::fake()->createWithContent('part0', $chunk0),
        ])->assertOk()->assertJsonPath('success', true);

        $this->actingAs($admin)->post(route('media.upload.chunk'), [
            'uuid' => $uuid,
            'chunk_index' => 1,
            'chunk' => UploadedFile::fake()->createWithContent('part1', $chunk1),
        ])->assertOk()->assertJsonPath('success', true);

        $completeRes = $this->actingAs($admin)->postJson(route('media.upload.complete'), [
            'uuid' => $uuid,
            'total_chunks' => 2,
        ]);

        $completeRes->assertOk()
            ->assertJsonPath('success', true)
            ->assertJsonPath('asset.status', MediaAsset::STATUS_READY)
            ->assertJsonPath('asset.size_bytes', strlen($pdfBytes));

        $asset = MediaAsset::where('uuid', $uuid)->firstOrFail();
        $this->assertTrue(Storage::disk('media_local')->exists($asset->raw_path));
        $this->assertSame($pdfBytes, Storage::disk('media_local')->get($asset->raw_path));
    }

    public function test_hmac_signed_transcode_webhook_updates_hls_asset_and_lesson_duration(): void
    {
        $admin = User::factory()->create(['role' => 'admin', 'is_approved' => true, 'password_changed_at' => now()]);
        $course = Course::create([
            'instructor_id' => $admin->id,
            'title' => 'Sovereign Streaming Course',
            'description' => 'Self-hosted HLS test course',
            'visibility' => 'public',
            'difficulty' => 'beginner',
            'pricing_model' => 'paid',
            'regular_price' => 50000,
            'status' => 'published',
        ]);
        $topic = CourseTopic::create([
            'course_id' => $course->id,
            'title' => 'Module 1',
            'is_free' => false,
            'price' => 25000,
            'order' => 1,
        ]);

        $asset = MediaAsset::create([
            'course_id' => $course->id,
            'uploaded_by' => $admin->id,
            'kind' => MediaAsset::KIND_VIDEO,
            'original_filename' => 'intro-architecture.mp4',
            'mime_type' => 'video/mp4',
            'size_bytes' => 1024000,
            'storage_disk' => 'media_local',
            'raw_bucket' => 'media_local',
            'raw_path' => 'videos/test/intro-architecture.mp4',
            'status' => MediaAsset::STATUS_TRANSCODING,
        ]);

        $lesson = Lesson::create([
            'course_topic_id' => $topic->id,
            'title' => 'Lesson 1',
            'lesson_type' => 'video',
            'video_type' => 'vault',
            'video_media_asset_id' => $asset->id,
            'duration' => 0,
            'is_free' => false,
            'is_preview' => false,
            'order' => 1,
        ]);

        $keyHex = bin2hex(random_bytes(16));
        $payload = [
            'asset_uuid' => $asset->uuid,
            'status' => 'ready',
            'hls_bucket' => 'media_local',
            'hls_manifest_path' => "hls/{$asset->uuid}/master.m3u8",
            'hls_key_hex' => $keyHex,
            'hls_key_iv' => bin2hex(random_bytes(16)),
            'duration_seconds' => 615,
            'resolutions' => ['360p', '480p', '720p'],
            'r2_synced' => false,
        ];
        $json = json_encode($payload);

        // Unsigned / wrong signature must be rejected
        $this->call('POST', '/api/media/webhook/transcode-complete', [], [], [], [
            'CONTENT_TYPE' => 'application/json',
            'HTTP_X_MAARIFAZONE_SIGNATURE' => 'invalid-sig',
        ], $json)->assertStatus(401);

        // Valid HMAC-SHA256 signature must succeed
        $validSig = hash_hmac('sha256', $json, 'test_webhook_secret_2026');
        $this->call('POST', '/api/media/webhook/transcode-complete', [], [], [], [
            'CONTENT_TYPE' => 'application/json',
            'HTTP_X_MAARIFAZONE_SIGNATURE' => $validSig,
        ], $json)->assertOk()->assertJsonPath('status', 'ready');

        $asset->refresh();
        $lesson->refresh();
        $this->assertSame(MediaAsset::STATUS_READY, $asset->status);
        $this->assertSame($keyHex, $asset->hls_key_encrypted);
        $this->assertSame(['360p', '480p', '720p'], $asset->resolutions);
        $this->assertSame(10, $lesson->duration);
    }

    public function test_hls_playlist_aes_key_and_document_enforce_enrollment_paywall(): void
    {
        Storage::fake('media_local');

        $admin = User::factory()->create(['role' => 'admin', 'is_approved' => true, 'password_changed_at' => now()]);
        $enrolledScholar = User::factory()->create(['role' => 'student', 'is_approved' => true, 'password_changed_at' => now()]);
        $unenrolledScholar = User::factory()->create(['role' => 'student', 'is_approved' => true, 'password_changed_at' => now()]);

        $course = Course::create([
            'instructor_id' => $admin->id,
            'title' => 'Paid Sovereign Course',
            'description' => 'Paywall verification course',
            'visibility' => 'public',
            'difficulty' => 'intermediate',
            'pricing_model' => 'paid',
            'regular_price' => 100000,
            'status' => 'published',
        ]);
        $topic = CourseTopic::create([
            'course_id' => $course->id,
            'title' => 'Paid Topic 1',
            'is_free' => false,
            'price' => 50000,
            'order' => 1,
        ]);

        $rawAesKey = random_bytes(16);
        $videoAsset = MediaAsset::create([
            'course_id' => $course->id,
            'uploaded_by' => $admin->id,
            'kind' => MediaAsset::KIND_VIDEO,
            'original_filename' => 'paid-lecture.mp4',
            'mime_type' => 'video/mp4',
            'size_bytes' => 512,
            'storage_disk' => 'media_local',
            'raw_bucket' => 'media_local',
            'raw_path' => 'videos/paid-lecture.mp4',
            'hls_bucket' => null,
            'hls_manifest_path' => 'hls/test-paid/master.m3u8',
            'hls_key_encrypted' => bin2hex($rawAesKey),
            'resolutions' => ['360p', '720p'],
            'status' => MediaAsset::STATUS_READY,
        ]);

        $pdfAsset = MediaAsset::create([
            'course_id' => $course->id,
            'uploaded_by' => $admin->id,
            'kind' => MediaAsset::KIND_PDF,
            'original_filename' => 'paid-handbook.pdf',
            'mime_type' => 'application/pdf',
            'size_bytes' => 30,
            'storage_disk' => 'media_local',
            'raw_bucket' => 'media_local',
            'raw_path' => 'documents/paid-handbook.pdf',
            'status' => MediaAsset::STATUS_READY,
        ]);

        Storage::disk('media_local')->put('hls/test-paid/master.m3u8', "#EXTM3U\n#EXT-X-STREAM-INF:BANDWIDTH=928000\n360p/index.m3u8\n");
        Storage::disk('media_local')->put('hls/test-paid/360p/index.m3u8', "#EXTM3U\n#EXT-X-KEY:METHOD=AES-128,URI=\"KEY_URI_PLACEHOLDER\"\n#EXTINF:6.0,\nseg_0001.ts\n");
        Storage::disk('media_local')->put('hls/test-paid/360p/seg_0001.ts', 'encrypted-ts-bytes');
        Storage::disk('media_local')->put('documents/paid-handbook.pdf', '%PDF-1.4 protected handbook');

        $lesson = Lesson::create([
            'course_topic_id' => $topic->id,
            'title' => 'Protected Lesson',
            'lesson_type' => 'video',
            'video_type' => 'vault',
            'video_media_asset_id' => $videoAsset->id,
            'attachment_media_asset_id' => $pdfAsset->id,
            'attachment_name' => 'paid-handbook.pdf',
            'is_free' => false,
            'is_preview' => false,
            'order' => 1,
        ]);
        $videoAsset->update(['lesson_id' => $lesson->id]);
        $pdfAsset->update(['lesson_id' => $lesson->id]);

        // Unenrolled scholar gets 403 everywhere
        $this->actingAs($unenrolledScholar)->get(route('media.hls.playlist', ['uuid' => $videoAsset->uuid]))->assertForbidden();
        $this->actingAs($unenrolledScholar)->get(route('media.hls.key', ['uuid' => $videoAsset->uuid]))->assertForbidden();
        $this->actingAs($unenrolledScholar)->get(route('media.document', ['uuid' => $pdfAsset->uuid]))->assertForbidden();

        // Topic-level enrollment unlocks the topic's HLS playlist, AES-128 key, and PDF
        Enrollment::create([
            'user_id' => $enrolledScholar->id,
            'course_id' => $course->id,
            'course_topic_id' => $topic->id,
            'status' => Enrollment::STATUS_APPROVED,
            'enrolled_at' => now(),
        ]);

        $masterRes = $this->actingAs($enrolledScholar)->get(route('media.hls.playlist', ['uuid' => $videoAsset->uuid]));
        $masterRes->assertOk();
        $this->assertStringContainsString("/media/{$videoAsset->uuid}/variant/360p/index.m3u8", $masterRes->getContent());

        $variantRes = $this->actingAs($enrolledScholar)->get(route('media.hls.variant', ['uuid' => $videoAsset->uuid, 'quality' => '360p']));
        $variantRes->assertOk();
        $this->assertStringContainsString("/media/{$videoAsset->uuid}/key", $variantRes->getContent());
        $this->assertStringContainsString("/media/{$videoAsset->uuid}/segment/360p/seg_0001.ts", $variantRes->getContent());

        $keyRes = $this->actingAs($enrolledScholar)->get(route('media.hls.key', ['uuid' => $videoAsset->uuid]));
        $keyRes->assertOk();
        $this->assertSame($rawAesKey, $keyRes->getContent());

        $docRes = $this->actingAs($enrolledScholar)->get(route('media.document', ['uuid' => $pdfAsset->uuid]));
        $docRes->assertOk();
        $this->assertSame('application/pdf', $docRes->headers->get('Content-Type'));
    }

    public function test_course_builder_has_zero_youtube_ui_and_admin_media_settings_is_admin_only(): void
    {
        $admin = User::factory()->create(['role' => 'admin', 'is_approved' => true, 'password_changed_at' => now()]);
        $scholar = User::factory()->create(['role' => 'student', 'is_approved' => true, 'password_changed_at' => now()]);

        $builderRes = $this->actingAs($admin)->get(route('admin.courses.create'));
        $builderRes->assertOk();
        $builderRes->assertDontSee('youtubePlaylistUrl');
        $builderRes->assertDontSee('Import Playlist');
        $builderRes->assertDontSee('streamed adaptively');
        $builderRes->assertSee('intro_media_asset_id');
        $builderRes->assertSee('init: "/admin/media/upload/init"', false);

        $this->actingAs($admin)->get(route('admin.settings.media'))
            ->assertOk()
            ->assertSee('Sovereign Media Storage Vault');

        $this->actingAs($scholar)->get(route('admin.settings.media'))->assertForbidden();
    }

    public function test_public_course_details_uses_maarifazone_native_hls_player_with_zero_youtube(): void
    {
        $admin = User::factory()->create(['role' => 'admin', 'is_approved' => true, 'password_changed_at' => now()]);
        $course = Course::create([
            'instructor_id' => $admin->id,
            'title' => 'Independent Sovereign Preview Course',
            'description' => '100% self-hosted Maarifazone course preview verification',
            'visibility' => 'public',
            'difficulty' => 'beginner',
            'pricing_model' => 'free',
            'status' => 'published',
        ]);
        $introAsset = MediaAsset::create([
            'course_id' => $course->id,
            'uploaded_by' => $admin->id,
            'kind' => MediaAsset::KIND_INTRO_VIDEO,
            'original_filename' => 'sovereign-intro.mp4',
            'mime_type' => 'video/mp4',
            'size_bytes' => 51200,
            'storage_disk' => 'media_local',
            'raw_bucket' => 'media_local',
            'raw_path' => 'videos/sovereign-intro.mp4',
            'hls_manifest_path' => 'hls/sovereign-intro/master.m3u8',
            'resolutions' => ['360p', '480p', '720p'],
            'status' => MediaAsset::STATUS_READY,
        ]);
        $course->update(['intro_media_asset_id' => $introAsset->id]);

        $res = $this->get(route('courses.show', $course->id));
        $res->assertOk()
            ->assertSee('mzCourseHeroStage', false)
            ->assertSee('mz-play-emblem', false)
            ->assertSee('mzInlinePlayerWrap', false)
            ->assertSee('mzShareEmbedTray', false)
            ->assertSee('webkit-playsinline', false)
            ->assertSee('playsinline: true', false)
            ->assertDontSee('maarifazone-cd-video-card__topbar-title', false)
            ->assertDontSee('Preview this course', false)
            ->assertDontSee('Free Preview', false)
            ->assertSee("/media/{$introAsset->uuid}/player-config", false)
            ->assertSee("/media/{$introAsset->uuid}/playlist.m3u8", false)
            ->assertDontSee('maarifazonePreviewModal', false)
            ->assertDontSee('MAARIFAZONE HLS', false)
            ->assertDontSee('Adaptive Encrypted Stream', false)
            ->assertDontSee('youtube.com/embed', false)
            ->assertDontSee('lessonVideoIframe', false)
            ->assertDontSee('introVideoIframe', false);

        // Backend Player Config API returns dynamic share + embed metadata (zero hardcoded URLs)
        $cfgRes = $this->getJson(route('media.player.config', ['uuid' => $introAsset->uuid]));
        $cfgRes->assertOk()
            ->assertJsonPath('uuid', $introAsset->uuid)
            ->assertJsonPath('can_embed', true)
            ->assertJsonStructure(['uuid', 'title', 'hls_url', 'stream_url', 'share_url', 'embed_url', 'embed_code', 'resolutions']);

        // Standalone YouTube-style embeddable preview player works, allows iframe embedding, has zero title noise & mobile playsinline
        $embedRes = $this->get(route('media.embed', ['uuid' => $introAsset->uuid]));
        $embedRes->assertOk()
            ->assertHeader('Content-Security-Policy', 'frame-ancestors *')
            ->assertSee('mzEmbedVideo', false)
            ->assertSee('webkit-playsinline', false)
            ->assertDontSee('mz-embed-brand', false);

        // Catalog course cards dynamically render clean thumbnails (zero text badges), full-frame click-to-play & Share/Embed
        $catalogRes = $this->get(route('courses.index'));
        $catalogRes->assertOk()
            ->assertSee('data-mz-card-player="1"', false)
            ->assertSee('mz-card-has-preview', false)
            ->assertSee('data-mz-card-play', false)
            ->assertSee('data-mz-card-share="link"', false)
            ->assertSee('course-card-player.js', false)
            ->assertSee("/media/{$introAsset->uuid}/player-config", false)
            ->assertDontSee('class="maarifazone-catalog-card__badges-tl"', false)
            ->assertDontSee('class="maarifazone-catalog-card__badges-tr"', false);
    }

    public function test_admin_can_update_course_with_vault_video_lessons_and_mobile_checkout_follows_hero_video(): void
    {
        $admin = User::factory()->create(['role' => 'admin', 'is_approved' => true, 'password_changed_at' => now()]);
        $course = Course::create([
            'instructor_id' => $admin->id,
            'title' => 'Bass Guitar Mastery',
            'description' => 'Hands-on bass guitar course',
            'visibility' => 'public',
            'difficulty' => 'beginner',
            'pricing_model' => 'paid',
            'regular_price' => 25000,
            'price_currency' => 'TZS',
            'status' => 'published',
        ]);

        $videoAsset = MediaAsset::create([
            'course_id' => $course->id,
            'uploaded_by' => $admin->id,
            'kind' => MediaAsset::KIND_VIDEO,
            'original_filename' => 'lesson-vault.mp4',
            'mime_type' => 'video/mp4',
            'size_bytes' => 102400,
            'storage_disk' => 'media_local',
            'raw_bucket' => 'media_local',
            'raw_path' => 'videos/lesson-vault.mp4',
            'status' => MediaAsset::STATUS_READY,
        ]);

        // Updating a course with video_type=vault and lesson_type=attachment passes validation cleanly
        $updateRes = $this->actingAs($admin)->putJson(route('admin.courses.update', $course->id), [
            'instructor_id' => $admin->id,
            'title' => 'Bass Guitar Mastery Updated',
            'description' => 'Updated bass guitar description',
            'visibility' => 'public',
            'difficulty' => 'beginner',
            'pricing_model' => 'paid',
            'price_currency' => 'TZS',
            'regular_price' => 25000,
            'status' => 'published',
            'topics' => [
                [
                    'title' => 'Module 1',
                    'description' => 'Getting started',
                    'is_free' => 0,
                    'price' => 0,
                    'order' => 0,
                    'lessons' => [
                        [
                            'title' => 'Vault Video Lesson',
                            'lesson_type' => 'video',
                            'video_type' => 'vault',
                            'video_media_asset_id' => $videoAsset->id,
                            'duration' => 12,
                            'is_preview' => 1,
                            'is_free' => 1,
                            'order' => 0,
                        ],
                        [
                            'title' => 'Practice Tabs ZIP',
                            'lesson_type' => 'attachment',
                            'video_type' => 'vault',
                            'duration' => 5,
                            'is_preview' => 0,
                            'is_free' => 0,
                            'order' => 1,
                        ],
                    ],
                ],
            ],
        ]);

        $updateRes->assertOk()->assertJsonPath('success', true);
        $this->assertDatabaseHas('lessons', [
            'title' => 'Vault Video Lesson',
            'video_type' => 'vault',
            'video_media_asset_id' => $videoAsset->id,
        ]);
        $this->assertDatabaseHas('lessons', [
            'title' => 'Practice Tabs ZIP',
            'lesson_type' => 'attachment',
        ]);

        // Missing media UUID returns clean JSON 404 (never HTML)
        $this->actingAs($admin)
            ->getJson(route('media.upload.status', ['uuid' => 'non-existent-uuid']))
            ->assertNotFound()
            ->assertJsonPath('success', false);

        // Mobile checkout CTA immediately follows the preview video frame before course title header
        $showRes = $this->get(route('courses.show', $course->id));
        $showRes->assertOk();
        $html = $showRes->getContent();
        $heroPos = strpos($html, 'id="mzCourseHeroCard"');
        $mobileCheckoutPos = strpos($html, 'id="mzMobileCheckoutCard"');
        $headerPos = strpos($html, 'class="maarifazone-cd-header"');

        $this->assertNotFalse($heroPos);
        $this->assertNotFalse($mobileCheckoutPos);
        $this->assertNotFalse($headerPos);
        $this->assertTrue($heroPos < $mobileCheckoutPos && $mobileCheckoutPos < $headerPos);
        $showRes->assertSee('Enroll / Pay Online', false)
            ->assertSee(route('courses.checkout', $course->id), false);
    }
}
