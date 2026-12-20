<?php

declare(strict_types=1);

namespace Modules\TourBooking\App\Models;

use App\Models\User;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Casts\Attribute;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Relations\HasOne;
use Modules\Wishlist\App\Models\Wishlist;
use Modules\TourBooking\App\Models\ServiceRoomMedia;
use Modules\TourBooking\App\Models\ServiceRoom;
use Modules\TourBooking\App\Models\ServiceTreatmentItem;
use Modules\TourBooking\App\Models\Concerns\HasSeasonalPricing;



final class Service extends Model
{
    use HasFactory;
    use HasSeasonalPricing;

    /**
     * The attributes that are mass assignable.
     *
     * @var array<int, string>
     */
    protected $fillable = [
        'title',
        'doctor_name',
'doctor_position', 
'doctor_description',
'doctor_image',
'doctor_video_url',
'consultant_button_url',
        'description',
        'treatment_section_title',
        'short_description',
        'slug',
        'rating_general',
        'rating_treatment',
        'reviews_count',
        'location',
        'latitude',
        'longitude',
        'service_type_id',
        'destination_id',
        'price_per_person',
        'full_price',
        'discount_price',
        'child_price',
        'infant_price',
        'security_deposit',
        'deposit_required',
        'deposit_percentage',
        'included',
        'excluded',
        'duration',
        'group_size',
        'languages',
        'check_in_time',
        'check_out_time',
        'ticket',
        'amenities',
        'facilities',
        'rules',
        'safety',
        'cancellation_policy',
        'meta',
        'is_featured',
        'is_popular',
        'badges',
        'results',
        'suitable_for',
        'not_suitable_for',
        'youtube_url',
        'show_on_homepage',
        'status',
        'video_url',
        'address',
        'email',
        'phone',
        'website',
        'social_links',
        'user_id',
        'is_new',
        'room_count',
        'adult_count',
        'children_count',
        'tour_plan_sub_title',
        'google_map_sub_title',
        'google_map_url',
        'is_per_person',
        'procedures_per_day',
        'meals_included',
        'tests_included',
        'doctor_exam_included',
        'airport_distance_km',
        'child_min_age',
        'child_discount',
        'meal_plan',
        'price_basis',
        'min_stay_nights',
        'transfer_info',
        'stars',
        'pool_indoor',
        'pool_outdoor',
        'has_spa',
        'free_transfer',
        'sort_weight',
        'price_segment',
    ];

    /**
     * The attributes that should be cast.
     *
     * @var array<string, string>
     */
    protected $casts = [
        'included' => 'json',
        'excluded' => 'json',
        'languages' => 'array',
        'amenities' => 'array',
        'facilities' => 'json',
        'rules' => 'json',
        'safety' => 'json',
        'cancellation_policy' => 'json',
        'meta' => 'json',
        'social_links' => 'json',
        'price_per_person' => 'decimal:2',
        'full_price' => 'decimal:2',
        'discount_price' => 'decimal:2',
        'child_price' => 'decimal:2',
        'infant_price' => 'decimal:2',
        'security_deposit' => 'decimal:2',
        'deposit_required' => 'boolean',
        'is_featured' => 'boolean',
        'is_popular' => 'boolean',
        'badges' => 'array',
        'results' => 'array',
        'suitable_for' => 'array',
        'not_suitable_for' => 'array',
        'show_on_homepage' => 'boolean',
        'status' => 'boolean',
        'is_new' => 'boolean',
        'is_per_person' => 'boolean',
        'meals_included' => 'boolean',
        'tests_included' => 'boolean',
        'doctor_exam_included' => 'boolean',
        'pool_indoor' => 'boolean',
        'pool_outdoor' => 'boolean',
        'has_spa' => 'boolean',
        'free_transfer' => 'boolean',
    ];

    protected static function booted(): void
    {
        // Slug dəyişəndə köhnə slug-u tarixçəyə yaz — SEO üçün köhnə URL 301 redirect alacaq
        static::updating(function (Service $service): void {
            if ($service->isDirty('slug')) {
                $oldSlug = $service->getOriginal('slug');
                if (!empty($oldSlug) && $oldSlug !== $service->slug) {
                    ServiceSlugHistory::updateOrCreate(
                        ['slug' => $oldSlug],
                        ['service_id' => $service->id]
                    );
                }
            }
        });
    }

    public function slugHistories(): HasMany
    {
        return $this->hasMany(ServiceSlugHistory::class);
    }

    /**
     * Get the service type of this service.
     */
    public function serviceType(): BelongsTo
    {
        return $this->belongsTo(ServiceType::class);
    }

    /**
     * Get the destination of this service.
     */
    public function destination(): BelongsTo
    {
        return $this->belongsTo(Destination::class);
    }

    /**
     * Get the user (owner) of this service.
     */
    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    /**
     * Get the media items for this service.
     */
    public function media(): HasMany
    {
        return $this->hasMany(ServiceMedia::class);
    }

    /**
     * Get the price list (PDF) items for this service.
     */
    public function priceLists(): HasMany
    {
        return $this->hasMany(ServicePriceList::class)->orderBy('display_order');
    }
public function rooms(): HasMany
{
    return $this->hasMany(ServiceRoom::class, 'service_id')->orderBy('display_order');
}

/**
 * Get active rooms for the service.
 */
public function activeRooms(): HasMany
{
    return $this->hasMany(ServiceRoom::class, 'service_id')
                ->where('status', true)
                ->orderBy('display_order');
}

/**
 * Check if service has rooms.
 */
public function availableRooms(): HasMany
{
    return $this->hasMany(ServiceRoom::class, 'service_id')
                ->where('status', true)
                ->where('quantity', '>', 0)
                ->orderBy('display_order');
}

/**
 * Check if service has rooms.
 */
public function hasRooms(): bool
{
    return $this->rooms()->exists();
}

public function getCheapestRoomPriceAttribute(): ?float
{
    $room = $this->activeRooms()->orderBy('price_per_night', 'asc')->first();
    return $room ? ($room->discount_price ?? $room->price_per_night) : null;
}

/**
 * Today's effective price after any active seasonal rule.
 * Falls back to discount_price / full_price / price_per_person.
 */
public function getCurrentPriceAttribute(): ?float
{
    return $this->priceForDate(null);
}

/**
 * Today's per-person price after any active seasonal rule.
 */
public function getCurrentPricePerPersonAttribute(): ?float
{
    return $this->priceForDate(null, $this->price_per_person ? (float) $this->price_per_person : null);
}
public function getMinRoomPriceAttribute(): ?float
{
    $room = $this->rooms()
        ->where('status', true)
        ->selectRaw('COALESCE(NULLIF(discount_price, 0), price_per_night) as effective_price')
        ->orderBy('effective_price')
        ->first();
        
    return $room ? (float) $room->effective_price : null;
}
    /**
     * Get the featured image for this service.
     */
    public function thumbnail(): HasOne
    {
        return $this->hasOne(ServiceMedia::class)
            ->where('is_thumbnail', true)
            ->withDefault();
    }

    /**
     * Diseases this sanatorium treats.
     */
    public function diseases(): \Illuminate\Database\Eloquent\Relations\BelongsToMany
    {
        return $this->belongsToMany(Disease::class, 'disease_sanatorium', 'sanatorium_id', 'disease_id')
            ->withTimestamps();
    }

    /**
     * Get the reviews for this service.
     */
    public function reviews(): HasMany
    {
        return $this->hasMany(Review::class);
    }

    public function activeReviews(): HasMany
    {
        return $this->hasMany(Review::class)->where('status', 1);
    }

    /**
     * Get the extra charges for this service.
     */
    public function extraCharges(): HasMany
    {
        return $this->hasMany(ExtraCharge::class);
    }

    /**
     * Get the availabilities for this service.
     */
    public function availabilities(): HasMany
    {
        return $this->hasMany(Availability::class);
    }

    /**
     * Get the bookings for this service.
     */
    public function bookings(): HasMany
    {
        return $this->hasMany(Booking::class);
    }

    /**
     * Get the itineraries for this service (if it's a tour).
     */
    public function itineraries(): HasMany
    {
        return $this->hasMany(TourItinerary::class)->orderBy('day_number');
    }

    /**
     * Get the translation for current locale.
     */
    public function translation(): HasOne
    {
        return $this->hasOne(ServiceTranslation::class)
            ->where('locale', app()->getLocale())
            ->withDefault();
    }

    /**
     * Get all translations for this service.
     */
    public function translations(): HasMany
    {
        return $this->hasMany(ServiceTranslation::class);
    }

    /**
     * Get the computed discounted price attribute.
     */
    protected function discountedPrice(): Attribute
    {
        return Attribute::make(
            get: function () {
                if (!empty($this->discount_price)) {
                    return $this->discount_price;
                }

                if (!empty($this->full_price)) {
                    return $this->full_price;
                }

                return $this->price_per_person;
            }
        );
    }

    /**
     * Get the computed discount percentage attribute.
     */
    protected function discountPercentage(): Attribute
    {
        return Attribute::make(
            get: function () {
                if (empty($this->full_price) || empty($this->discount_price)) {
                    return 0;
                }

                return round((($this->full_price - $this->discount_price) / $this->full_price) * 100);
            }
        );
    }

    /**
     * Owner request (15.12.2026): these 5★ sanatoriums show a 5.0 guest rating
     * (yellow ★ on cards, compare table, akcii) wherever they have published reviews.
     * Real review data is not changed; JSON-LD keeps the real average.
     */
    public const FIVE_STAR_RATING_SLUG_PARTS = [
        'sairme-north', 'sairme-hotels', 'sairme-south', 'gashalti', 'chinar', 'lankaran-springs', 'garabagh',
    ];

    public static function isFiveStarRated(?string $slug): bool
    {
        if (! $slug) {
            return false;
        }
        foreach (self::FIVE_STAR_RATING_SLUG_PARTS as $part) {
            if (str_contains($slug, $part)) {
                return true;
            }
        }

        return false;
    }

    /** Rating to display: 5.0 for the owner's 5★ list (only when there is a real rating), otherwise the real average. */
    public static function displayRating(?string $slug, $avg)
    {
        return ($avg !== null && (float) $avg > 0 && self::isFiveStarRated($slug)) ? 5.0 : $avg;
    }

    /** withAvg('activeReviews', 'rating') → active_reviews_avg_rating */
    public function getActiveReviewsAvgRatingAttribute($value)
    {
        return self::displayRating($this->attributes['slug'] ?? null, $value);
    }

    /**
     * Get the computed average rating attribute.
     */
    protected function averageRating(): Attribute
    {
        return Attribute::make(
            get: function () {
                return self::displayRating($this->slug, $this->reviews()->where('status', true)->avg('rating') ?? 0);
            }
        );
    }

    /**
     * Get the computed review count attribute.
     */
    protected function reviewCount(): Attribute
    {
        return Attribute::make(
            get: function () {
                return $this->reviews()->where('status', true)->count();
            }
        );
    }

    /**
     * Featured services scope.
     */
    public function scopeFeatured($query)
    {
        return $query->where('is_featured', true);
    }

    /**
     * Popular services scope.
     */
    public function scopePopular($query)
    {
        return $query->where('is_popular', true);
    }

    /**
     * Homepage services scope.
     */
    public function scopeShowOnHomepage($query)
    {
        return $query->where('show_on_homepage', true);
    }

    /**
     * Active services scope.
     */
    public function scopeActive($query)
    {
        return $query->where('status', true);
    }

    /**
     * Service type scope.
     */
    public function scopeOfType($query, $typeId)
    {
        return $query->where('service_type_id', $typeId);
    }

    /**
     * By price range scope.
     */
    public function scopeByPriceRange($query, $min, $max)
    {
        return $query->whereBetween('discounted_price', [$min, $max]);
    }

    /**
     * Search by location scope.
     */
    public function scopeByLocation($query, $location)
    {
        return $query->where('location', 'like', "%{$location}%");
    }

    public function getPriceDisplayAttribute()
    {
        if ($this->is_per_person) {
            return currency($this->price_per_person);
        }

        return $this->discount_price
            ? '<del>' . currency($this->full_price) . '</del> ' . currency($this->discount_price)
            : currency($this->full_price);
    }

    public function wishlists()
    {
        return $this->morphMany(Wishlist::class, 'wishable');
    }

    public function myWishlist()
    {
        return $this->hasOne(Wishlist::class, 'wishable_id', 'id')->where('user_id', auth()->id());
    }

    public function seller()
    {
        return $this->belongsTo(User::class, 'user_id')->select('id', 'name', 'email', 'image', 'username');
    }
    public function treatmentItems(): HasMany
{
    return $this->hasMany(ServiceTreatmentItem::class)->orderBy('display_order');
}

    /**
     * YouTube video ID extracted from youtube_url (watch, youtu.be, embed, shorts, live links).
     */
    public function getYoutubeIdAttribute(): ?string
    {
        $url = trim((string) $this->youtube_url);
        if ($url === '') {
            return null;
        }
        if (preg_match('~(?:youtube(?:-nocookie)?\.com/(?:watch\?(?:.*&)?v=|embed/|shorts/|live/|v/)|youtu\.be/)([A-Za-z0-9_-]{11})~i', $url, $m)) {
            return $m[1];
        }

        return null;
    }

    /**
     * Count one page view for today (stored per day so a rolling 7-day total can be shown).
     */
    public function recordView(): void
    {
        try {
            $today = now()->toDateString();
            $updated = \Illuminate\Support\Facades\DB::table('service_daily_views')
                ->where('service_id', $this->id)->where('viewed_on', $today)
                ->increment('views');
            if (!$updated) {
                \Illuminate\Support\Facades\DB::table('service_daily_views')->insertOrIgnore([
                    'service_id' => $this->id, 'viewed_on' => $today, 'views' => 1,
                ]);
            }
        } catch (\Throwable $e) {
            // table not migrated yet - never break the page
        }
    }

    /**
     * Page views over the last 7 days (today included).
     */
    public function getViewsCountAttribute(): int
    {
        try {
            return (int) \Illuminate\Support\Facades\DB::table('service_daily_views')
                ->where('service_id', $this->id)
                ->where('viewed_on', '>=', now()->subDays(6)->toDateString())
                ->sum('views');
        } catch (\Throwable $e) {
            return 0;
        }
    }
}
