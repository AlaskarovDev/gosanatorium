<?php

declare(strict_types=1);

namespace Modules\TourBooking\App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Factories\HasFactory;

final class ServiceMedia extends Model
{
    use HasFactory;

    /**
     * The attributes that are mass assignable.
     *
     * @var array<int, string>
     */
    protected $fillable = [
        'service_id',
        'file_path',
        'file_type',
        'file_name',
        'caption',
        'category',
        'is_featured',
        'is_thumbnail',
        'display_order',
    ];

    /**
     * The attributes that should be cast.
     *
     * @var array<string, string>
     */
    protected $casts = [
        'is_featured' => 'boolean',
        'is_thumbnail' => 'boolean',
        'display_order' => 'integer',
    ];

    public const CATEGORIES = ['exterior', 'interior', 'restaurant', 'treatment', 'rooms', 'other'];

    /**
     * Category with fallback to "other" for legacy / unknown values.
     */
    public function getGalleryCategoryAttribute(): string
    {
        return in_array($this->category, self::CATEGORIES, true) ? $this->category : 'other';
    }

    /**
     * Caption used as alt text: a curated description from config/media_captions.php wins,
     * otherwise the caption stored in the DB.
     */
    public function getCaptionAttribute($value): ?string
    {
        $path = ltrim((string) ($this->attributes['file_path'] ?? ''), '/');
        static $map = null;
        if ($map === null) {
            // read the file directly: works even when the server has a cached config
            $file = config_path('media_captions.php');
            $map = is_file($file) ? (array) require $file : [];
        }
        $curated = $path !== '' ? ($map[$path] ?? null) : null;

        return $curated ?? $value;
    }

    /**
     * Get the service that this media belongs to.
     */
    public function service(): BelongsTo
    {
        return $this->belongsTo(Service::class);
    }

    /**
     * Images only scope.
     */
    public function scopeImages($query)
    {
        return $query->where('file_type', 'image');
    }

    /**
     * Videos only scope.
     */
    public function scopeVideos($query)
    {
        return $query->where('file_type', 'video');
    }

    /**
     * Featured media scope.
     */
    public function scopeFeatured($query)
    {
        return $query->where('is_featured', true);
    }

    /**
     * Thumbnail media scope.
     */
    public function scopeThumbnail($query)
    {
        return $query->where('is_thumbnail', true);
    }
} 