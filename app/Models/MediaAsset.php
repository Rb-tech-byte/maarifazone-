<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Str;

/**
 * MediaAsset Model
 *
 * Represents a sovereign self-hosted video, PDF, slide deck, or learning material
 * stored in Maarifazone's private vault (RustFS + optional Cloudflare R2 edge mirror
 * + automatic local private fallback).
 *
 * @package App\Models
 * @author Renatus Bernardo
 */
class MediaAsset extends Model
{
    public const STATUS_UPLOADING = 'uploading';
    public const STATUS_UPLOADED = 'uploaded';
    public const STATUS_TRANSCODING = 'transcoding';
    public const STATUS_READY = 'ready';
    public const STATUS_FAILED = 'failed';

    public const KIND_VIDEO = 'video';
    public const KIND_INTRO_VIDEO = 'intro_video';
    public const KIND_PDF = 'pdf';
    public const KIND_PPT = 'ppt';
    public const KIND_DOCUMENT = 'document';
    public const KIND_MATERIAL = 'material';

    protected $fillable = [
        'uuid',
        'course_id',
        'lesson_id',
        'uploaded_by',
        'kind',
        'original_filename',
        'mime_type',
        'size_bytes',
        'duration_seconds',
        'storage_disk',
        'raw_bucket',
        'raw_path',
        'hls_bucket',
        'hls_manifest_path',
        'hls_key_encrypted',
        'hls_key_iv',
        'resolutions',
        'r2_synced',
        'r2_bucket',
        'r2_path',
        'r2_synced_at',
        'status',
        'error_message',
        'metadata',
    ];

    protected $hidden = [
        'hls_key_encrypted',
        'hls_key_iv',
        'storage_disk',
        'raw_bucket',
        'raw_path',
        'hls_bucket',
        'hls_manifest_path',
        'r2_bucket',
        'r2_path',
    ];

    protected $casts = [
        'size_bytes' => 'integer',
        'duration_seconds' => 'integer',
        'hls_key_encrypted' => 'encrypted',
        'resolutions' => 'array',
        'r2_synced' => 'boolean',
        'r2_synced_at' => 'datetime',
        'metadata' => 'array',
    ];

    protected static function booted(): void
    {
        static::creating(function (MediaAsset $asset) {
            if (empty($asset->uuid)) {
                $asset->uuid = (string) Str::uuid();
            }
        });
    }

    public function course(): BelongsTo
    {
        return $this->belongsTo(Course::class);
    }

    public function lesson(): BelongsTo
    {
        return $this->belongsTo(Lesson::class);
    }

    public function uploader(): BelongsTo
    {
        return $this->belongsTo(User::class, 'uploaded_by');
    }

    public function isVideo(): bool
    {
        return in_array($this->kind, [self::KIND_VIDEO, self::KIND_INTRO_VIDEO], true);
    }

    public function isHlsReady(): bool
    {
        return $this->status === self::STATUS_READY && ! empty($this->hls_manifest_path);
    }

    public function isProcessing(): bool
    {
        return in_array($this->status, [self::STATUS_UPLOADING, self::STATUS_UPLOADED, self::STATUS_TRANSCODING], true);
    }

    public function getHumanSizeAttribute(): string
    {
        $bytes = max(0, (int) $this->size_bytes);
        if ($bytes < 1024) {
            return $bytes . ' B';
        }
        $units = ['KB', 'MB', 'GB', 'TB'];
        $power = min((int) floor(log($bytes, 1024)), count($units));
        return round($bytes / (1024 ** $power), 2) . ' ' . $units[$power - 1];
    }

    public function getDurationMinutesAttribute(): int
    {
        if (! $this->duration_seconds || $this->duration_seconds <= 0) {
            return 0;
        }
        return (int) max(1, round($this->duration_seconds / 60));
    }

    /**
     * Safe, storage-agnostic summary for Course Builder UI (never leaks bucket/disk/R2 details).
     */
    public function toBuilderSummary(): array
    {
        return [
            'id' => $this->id,
            'uuid' => $this->uuid,
            'kind' => $this->kind,
            'original_filename' => $this->original_filename,
            'mime_type' => $this->mime_type,
            'size_bytes' => $this->size_bytes,
            'human_size' => $this->human_size,
            'duration_seconds' => $this->duration_seconds,
            'duration_minutes' => $this->duration_minutes,
            'resolutions' => $this->resolutions ?? [],
            'status' => $this->status,
            'status_label' => match ($this->status) {
                self::STATUS_UPLOADING => 'Uploading...',
                self::STATUS_UPLOADED => 'Queued for Optimization',
                self::STATUS_TRANSCODING => 'Optimizing for Streaming...',
                self::STATUS_READY => $this->isVideo() ? 'Ready to Stream' : 'Ready',
                self::STATUS_FAILED => 'Processing Failed',
                default => ucfirst((string) $this->status),
            },
            'hls_ready' => $this->isHlsReady(),
            'error_message' => $this->error_message,
        ];
    }
}

