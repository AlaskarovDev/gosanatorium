<?php

declare(strict_types=1);

namespace Modules\TourBooking\App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;

final class Disease extends Model
{
    protected $fillable = [
        'slug',
        'name_ru',
        'name_az',
        'name_en',
        'h1_ru',
        'h1_az',
        'h1_en',
        'image',
        'description_ru',
        'description_az',
        'description_en',
        'sort_order',
        'is_active',
    ];

    protected $casts = [
        'is_active' => 'boolean',
        'sort_order' => 'integer',
    ];

    public function sanatoriums(): BelongsToMany
    {
        return $this->belongsToMany(Service::class, 'disease_sanatorium', 'disease_id', 'sanatorium_id')
            ->withTimestamps();
    }

    public function scopeActive(Builder $query): Builder
    {
        return $query->where('is_active', true);
    }

    /** Bug 3: public lists show only active, non-legacy categories that have at least one active sanatorium. */
    public function scopeVisible(Builder $query): Builder
    {
        return $query->where('is_active', true)
            ->whereNotIn('slug', array_keys(self::LEGACY_SLUGS))
            ->whereHas('sanatoriums', fn (Builder $q) => $q->where('services.status', true));
    }

    public function scopeOrdered(Builder $query): Builder
    {
        return $query->orderBy('sort_order')->orderBy('id');
    }

    /**
     * Language of the current page (URL prefix: ru / az / en); other languages fall back to Russian.
     */
    private static function pageLang(): string
    {
        $lang = (string) (request()->attributes->get('display_lang') ?: app()->getLocale());

        return in_array($lang, ['az', 'en'], true) ? $lang : 'ru';
    }

    /**
     * Front-end string in the language of the current page (ru / az / en) from the translate language files.
     */
    public static function t(string $key): string
    {
        $lang = self::pageLang();
        $text = trans('translate.' . $key, [], $lang);

        return $text === 'translate.' . $key ? trans('translate.' . $key, [], 'ru') : $text;
    }

    private function localized(string $field): ?string
    {
        $value = $this->{$field . '_' . self::pageLang()};

        return filled($value) ? $value : $this->{$field . '_ru'};
    }

    public function getNameAttribute(): string
    {
        return (string) $this->localized('name');
    }

    /** Main slugs of the treatment directions (menu, homepage cards, /napravleniya-lecheniya). */
    public const MAIN_SLUGS = ['sustavy', 'kozha', 'nevrologiya', 'ginekologiya', 'urologiya', 'zhkt', 'diabet'];

    /** Old filter values => current slugs (301-redirected). */
    public const LEGACY_SLUGS = [
        'joints' => 'sustavy',
        'skin' => 'kozha',
        'psoriaz' => 'kozha',
        'gyneco' => 'ginekologiya',
        'neuro' => 'nevrologiya',
        'gastro' => 'zhkt',
        'endo' => 'diabet',
        // Bug 3: old empty duplicates of sustavy / kozha
        'bolezni-sustavov' => 'sustavy',
        'bolezni-kozhi' => 'kozha',
        // links inside older blog posts
        'bolezni-nervnoj-sistemy' => 'nevrologiya',
    ];

    /** H1 of the filtered sanatorium list, e.g. «Санатории для лечения суставов». */
    public function getH1Attribute(): string
    {
        $h1 = $this->localized('h1');
        if (filled($h1)) {
            return (string) $h1;
        }

        return (self::pageLang() === 'ru' ? 'Санатории: ' : (self::pageLang() === 'az' ? 'Sanatoriyalar: ' : 'Sanatoriums: ')) . $this->name;
    }

    public function getDescriptionAttribute(): ?string
    {
        return $this->localized('description');
    }

    /**
     * Admin description for public pages, or '' when it is a placeholder
     * (test values like «aaaa» or a single word shorter than 40 characters of text).
     */
    public function getPublicDescriptionAttribute(): string
    {
        $html = (string) $this->description;
        $text = trim(preg_replace('/[\s\x{00A0}]+/u', ' ', html_entity_decode(strip_tags($html), ENT_QUOTES | ENT_HTML5, 'UTF-8')) ?? '');

        return mb_strlen($text) >= 40 ? $html : '';
    }

    /**
     * Meta description (≤160 chars): the admin description when it is a real sentence,
     * otherwise a generated one (short admin texts like «Урология» or test values are not shown to Google).
     */
    public function getMetaDescriptionAttribute(): string
    {
        $text = trim(preg_replace('/\s+/u', ' ', html_entity_decode(strip_tags((string) $this->description), ENT_QUOTES | ENT_HTML5, 'UTF-8')) ?? '');
        if (mb_strlen($text) >= 70) {
            return \Illuminate\Support\Str::limit($text, 157);
        }

        $h1 = rtrim($this->h1, '. ');

        return match (self::pageLang()) {
            'az' => $h1 . ' — Naftalan, Bakı, Lənkəran və Gürcüstan: qiymətlər, prosedurlar, qonaq rəyləri. Sanatoriyanı pulsuz seçirik.',
            'en' => $h1 . ' in Naftalan, Baku, Lankaran and Georgia: prices, procedures and guest reviews. Free help choosing a sanatorium.',
            default => $h1 . ' в Нафталане, Баку, Ленкорани и Грузии: цены, процедуры, отзывы гостей. Бесплатно поможем выбрать санаторий.',
        };
    }

    /**
     * Bundled cover photos (public/images/diseases/{slug}.jpg) are CC0 stock photos (StockSnap / rawpixel public domain):
     * no attribution is required, so no photo credit line is shown.
     */
    /** Bump when the bundled cover photos are replaced, so browsers do not keep the old cached files. */
    public const COVER_VERSION = '2026-12';

    public function getImageCreditAttribute(): ?string
    {
        return null;
    }

    public function getImageUrlAttribute(): string
    {
        // A bundled default cover (images/diseases/…) is replaced by the direction's own photo when one is bundled,
        // e.g. «Гинекология» pointed at urologiya.jpg and «Диабет» at metabolizm.jpg. Admin uploads are kept as is.
        $image = (string) $this->image;
        if (($image === '' || str_starts_with($image, 'images/diseases/')) && $this->slug
            && is_file(public_path('images/diseases/' . $this->slug . '.jpg'))) {
            return asset('images/diseases/' . $this->slug . '.jpg') . '?v=' . self::COVER_VERSION;
        }

        return asset($image ?: 'images/diseases/placeholder.svg');
    }
}
