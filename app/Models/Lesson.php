<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;

/**
 * Lesson Model
 *
 * This model represents a lesson for a course.
 *
 * @package App\Models
 * @author Renatus Bernardo
 */
class Lesson extends Model
{
    protected $fillable = [
        'course_topic_id',
        'title',
        'lesson_type',
        'description',
        'content_text',
        'video_type',
        'video_url',
        'video_path',
        'video_media_asset_id',
        'attachment_path',
        'attachment_name',
        'attachment_type',
        'attachment_media_asset_id',
        'duration',
        'is_preview',
        'is_free',
        'price',
        'drip_days',
        'drip_date',
        'is_live',
        'live_class_id',
        'order',
    ];

    protected $appends = [
        'video_url',
        'attachment_url',
    ];

    protected $casts = [
        'duration'      => 'integer',
        'is_preview'    => 'boolean',
        'is_free'       => 'boolean',
        'price'         => 'decimal:2',
        'drip_days'     => 'integer',
        'drip_date'     => 'datetime',
        'is_live'       => 'boolean',
        'live_class_id' => 'integer',
        'order'         => 'integer',
    ];

    /**
     * Accessor for full attachment URL if an attachment file is uploaded.
     */
    public function getAttachmentUrlAttribute(): ?string
    {
        if ($this->attachment_media_asset_id) {
            $asset = $this->relationLoaded('attachmentMediaAsset')
                ? $this->attachmentMediaAsset
                : $this->attachmentMediaAsset()->first();
            if ($asset) {
                return route('media.document', ['uuid' => $asset->uuid]);
            }
        }

        if (!$this->attachment_path) {
            return null;
        }

        if (filter_var($this->attachment_path, FILTER_VALIDATE_URL)) {
            return $this->attachment_path;
        }

        return asset('storage/' . ltrim($this->attachment_path, '/'));
    }

    /**
     * Get the sovereign video MediaAsset attached to this lesson.
     */
    public function videoMediaAsset(): BelongsTo
    {
        return $this->belongsTo(MediaAsset::class, 'video_media_asset_id');
    }

    /**
     * Get the sovereign document/material MediaAsset attached to this lesson.
     */
    public function attachmentMediaAsset(): BelongsTo
    {
        return $this->belongsTo(MediaAsset::class, 'attachment_media_asset_id');
    }

    /**
     * Get the topic that owns the lesson.
     */
    public function topic(): BelongsTo
    {
        return $this->belongsTo(CourseTopic::class, 'course_topic_id');
    }

    /**
     * Get the live class linked to this lesson.
     */
    public function liveClass(): BelongsTo
    {
        return $this->belongsTo(LiveClass::class, 'live_class_id');
    }

    /**
     * Get the progress records for the lesson.
     */
    public function progress(): HasMany
    {
        return $this->hasMany(LessonProgress::class);
    }

    /**
     * Accessor for computed Video url attribute.
     */
    public function getVideoUrlAttribute(): ?string
    {
        if ($this->video_media_asset_id) {
            $asset = $this->relationLoaded('videoMediaAsset')
                ? $this->videoMediaAsset
                : $this->videoMediaAsset()->first();
            if ($asset) {
                return $asset->isHlsReady()
                    ? route('media.hls.playlist', ['uuid' => $asset->uuid])
                    : route('media.stream', ['uuid' => $asset->uuid]);
            }
        }

        // Legacy external URL support only if already stored on old records
        if ($this->video_type === 'url' || $this->video_type === 'youtube' || $this->video_type === 'vimeo') {
            return $this->attributes['video_url'] ?? null;
        }

        // Legacy local file path streaming
        if ($this->video_path) {
            $path = ltrim($this->video_path, '/');
            return url('/api/video/stream?path=' . urlencode($path));
        }

        return null;
    }

    /**
     * Get formatted duration as hours:minutes
     */
    public function getFormattedDurationAttribute(): string
    {
        if (!$this->duration || $this->duration <= 0) {
            return '';
        }

        $hours = floor($this->duration / 60);
        $minutes = $this->duration % 60;

        if ($hours > 0) {
            return $hours . ':' . str_pad($minutes, 2, '0', STR_PAD_LEFT);
        }

        return '0:' . str_pad($minutes, 2, '0', STR_PAD_LEFT);
    }
}
