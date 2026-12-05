<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Support\Str;

/**
 * Course Category Model
 *
 * Represents both main (top-level) categories and subcategories (`parent_id`) for courses.
 *
 * @package App\Models
 * @author Renatus Bernardo
 */
class CourseCategory extends Model
{
    protected $fillable = [
        'parent_id',
        'name',
        'slug',
        'icon',
        'description',
        'is_active',
        'display_order',
    ];

    protected $casts = [
        'parent_id' => 'integer',
        'is_active' => 'boolean',
        'display_order' => 'integer',
    ];

    /**
     * Booted.
     */
    protected static function booted(): void
    {
        static::saving(function (CourseCategory $category) {
            if (empty($category->slug)) {
                $category->slug = Str::slug($category->name);
            }
        });
    }

    /**
     * Parent category (null for main/top-level categories).
     */
    public function parent(): BelongsTo
    {
        return $this->belongsTo(self::class, 'parent_id');
    }

    /**
     * Subcategories belonging to this parent category.
     */
    public function children(): HasMany
    {
        return $this->hasMany(self::class, 'parent_id')
            ->orderBy('display_order')
            ->orderBy('name');
    }

    /**
     * Alias for children().
     */
    public function subcategories(): HasMany
    {
        return $this->children();
    }

    /**
     * Scope: only top-level / main categories.
     */
    public function scopeParents(Builder $query): Builder
    {
        return $query->whereNull('parent_id');
    }

    /**
     * Scope: only subcategories.
     */
    public function scopeSubcategories(Builder $query): Builder
    {
        return $query->whereNotNull('parent_id');
    }

    /**
     * Determine whether this record is a subcategory.
     */
    public function isSubcategory(): bool
    {
        return ! empty($this->parent_id);
    }

    /**
     * Display label including parent hierarchy when applicable.
     */
    public function getFullNameAttribute(): string
    {
        if ($this->parent_id) {
            $parent = $this->relationLoaded('parent') ? $this->parent : $this->parent()->first();
            if ($parent) {
                return $parent->name . ' › ' . $this->name;
            }
        }

        return (string) $this->name;
    }

    /**
     * Eloquent hasMany relationship for Courses.
     */
    public function courses(): HasMany
    {
        return $this->hasMany(Course::class, 'course_category_id');
    }
}
