<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        if (! Schema::hasTable('media_assets')) {
            Schema::create('media_assets', function (Blueprint $table) {
                $table->id();
                $table->uuid('uuid')->unique();
                $table->unsignedBigInteger('course_id')->nullable()->index();
                $table->unsignedBigInteger('lesson_id')->nullable()->index();
                $table->unsignedBigInteger('uploaded_by')->nullable()->index();

                // Asset classification: video, intro_video, pdf, ppt, document, material
                $table->string('kind', 32)->default('video')->index();
                $table->string('original_filename');
                $table->string('mime_type', 120)->nullable();
                $table->unsignedBigInteger('size_bytes')->default(0);
                $table->unsignedInteger('duration_seconds')->nullable();

                // Storage backend details (completely hidden from Instructors/Course Builder)
                $table->string('storage_disk', 32)->default('media_local')->index();
                $table->string('raw_bucket', 100)->nullable();
                $table->string('raw_path', 500)->nullable();

                // Adaptive HLS streaming details (AES-128 encrypted)
                $table->string('hls_bucket', 100)->nullable();
                $table->string('hls_manifest_path', 500)->nullable();
                $table->text('hls_key_encrypted')->nullable();
                $table->string('hls_key_iv', 64)->nullable();
                $table->json('resolutions')->nullable();

                // Optional Cloudflare R2 edge replication status
                $table->boolean('r2_synced')->default(false)->index();
                $table->string('r2_bucket', 100)->nullable();
                $table->string('r2_path', 500)->nullable();
                $table->timestamp('r2_synced_at')->nullable();

                // Lifecycle status: uploading, uploaded, transcoding, ready, failed
                $table->string('status', 32)->default('uploading')->index();
                $table->text('error_message')->nullable();
                $table->json('metadata')->nullable();

                $table->timestamps();

                $table->foreign('course_id')->references('id')->on('courses')->nullOnDelete();
                $table->foreign('lesson_id')->references('id')->on('lessons')->nullOnDelete();
                $table->foreign('uploaded_by')->references('id')->on('users')->nullOnDelete();
            });
        }

        if (Schema::hasTable('lessons')) {
            Schema::table('lessons', function (Blueprint $table) {
                if (! Schema::hasColumn('lessons', 'video_media_asset_id')) {
                    $table->unsignedBigInteger('video_media_asset_id')->nullable()->after('video_path')->index();
                    $table->foreign('video_media_asset_id')->references('id')->on('media_assets')->nullOnDelete();
                }
                if (! Schema::hasColumn('lessons', 'attachment_media_asset_id')) {
                    $table->unsignedBigInteger('attachment_media_asset_id')->nullable()->after('attachment_type')->index();
                    $table->foreign('attachment_media_asset_id')->references('id')->on('media_assets')->nullOnDelete();
                }
            });
        }

        if (Schema::hasTable('courses')) {
            Schema::table('courses', function (Blueprint $table) {
                if (! Schema::hasColumn('courses', 'intro_media_asset_id')) {
                    $table->unsignedBigInteger('intro_media_asset_id')->nullable()->after('intro_video')->index();
                    $table->foreign('intro_media_asset_id')->references('id')->on('media_assets')->nullOnDelete();
                }
            });
        }
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        if (Schema::hasTable('courses') && Schema::hasColumn('courses', 'intro_media_asset_id')) {
            Schema::table('courses', function (Blueprint $table) {
                $table->dropForeign(['intro_media_asset_id']);
                $table->dropColumn('intro_media_asset_id');
            });
        }

        if (Schema::hasTable('lessons')) {
            Schema::table('lessons', function (Blueprint $table) {
                if (Schema::hasColumn('lessons', 'video_media_asset_id')) {
                    $table->dropForeign(['video_media_asset_id']);
                    $table->dropColumn('video_media_asset_id');
                }
                if (Schema::hasColumn('lessons', 'attachment_media_asset_id')) {
                    $table->dropForeign(['attachment_media_asset_id']);
                    $table->dropColumn('attachment_media_asset_id');
                }
            });
        }

        Schema::dropIfExists('media_assets');
    }
};

