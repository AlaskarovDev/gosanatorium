<?php

declare(strict_types=1);

namespace App\Support;

use Illuminate\Support\Facades\Schema;
use Modules\TourBooking\App\Services\FromPrice;

/**
 * Price segment of a sanatorium: «Эконом» / «Комфорт» / «Премиум».
 *
 * Automatic by the «от» price per person per night at 2-person occupancy (FromPrice; a «за номер (2 гостя)»
 * price is divided by 2): up to $econom_max — Эконом, up to $comfort_max — Комфорт, above — Премиум.
 * Thresholds are edited in Admin → «🇬🇪 Каталог Грузии» (storage/app/price-segments.json, untouched by the deploy);
 * a sanatorium can have a manual segment (services.price_segment, NULL = automatic).
 */
final class PriceSegment
{
    public const ECONOM = 'econom';

    public const COMFORT = 'comfort';

    public const PREMIUM = 'premium';

    public const DEFAULTS = ['econom_max' => 70, 'comfort_max' => 120];

    /** @var array{econom_max: float, comfort_max: float}|null */
    private static ?array $cache = null;

    private static ?bool $columnReady = null;

    /** @var array<int, string|null> */
    private static array $memo = [];

    /** @return array<string, string> key => label in the page language, cheapest first */
    public static function labels(): array
    {
        return app()->getLocale() === 'ru'
            ? [self::ECONOM => 'Эконом', self::COMFORT => 'Комфорт', self::PREMIUM => 'Премиум']
            : [self::ECONOM => 'Economy', self::COMFORT => 'Comfort', self::PREMIUM => 'Premium'];
    }

    public static function label(?string $key): string
    {
        return self::labels()[(string) $key] ?? '';
    }

    /** 1 = Эконом, 2 = Комфорт, 3 = Премиум, 9 = unknown (for sorting). */
    public static function rank(?string $key): int
    {
        return [self::ECONOM => 1, self::COMFORT => 2, self::PREMIUM => 3][(string) $key] ?? 9;
    }

    public static function isValid(?string $key): bool
    {
        return in_array($key, [self::ECONOM, self::COMFORT, self::PREMIUM], true);
    }

    public static function storePath(): string
    {
        return storage_path('app/price-segments.json');
    }

    /** @return array{econom_max: float, comfort_max: float} */
    public static function thresholds(): array
    {
        if (self::$cache !== null) {
            return self::$cache;
        }
        $data = [];
        if (is_file(self::storePath())) {
            $json = json_decode((string) file_get_contents(self::storePath()), true);
            $data = is_array($json) ? $json : [];
        }

        return self::$cache = self::normalize($data);
    }

    /**
     * @param array<string, mixed> $d
     * @return array{econom_max: float, comfort_max: float}
     */
    public static function normalize(array $d): array
    {
        $num = fn ($v, $def) => is_numeric($v) && (float) $v > 0 ? round((float) $v, 2) : (float) $def;
        $econom = $num($d['econom_max'] ?? null, self::DEFAULTS['econom_max']);
        $comfort = $num($d['comfort_max'] ?? null, self::DEFAULTS['comfort_max']);
        if ($comfort <= $econom) {
            $comfort = $econom + 1;
        }

        return ['econom_max' => $econom, 'comfort_max' => $comfort];
    }

    /** @param array<string, mixed> $data */
    public static function save(array $data): void
    {
        $path = self::storePath();
        if (is_file($path)) {
            @copy($path, $path . '.bak');
        }
        $tmp = $path . '.tmp';
        file_put_contents($tmp, json_encode(self::normalize($data), JSON_PRETTY_PRINT), LOCK_EX);
        rename($tmp, $path);
        self::$cache = null;
        self::$memo = [];
    }

    public static function columnReady(): bool
    {
        if (self::$columnReady === null) {
            try {
                self::$columnReady = Schema::hasColumn('services', 'price_segment');
            } catch (\Throwable) {
                self::$columnReady = false;
            }
        }

        return self::$columnReady;
    }

    /** Manual segment of the sanatorium (admin), null = automatic. */
    public static function manual($service): ?string
    {
        if (! $service || ! self::columnReady()) {
            return null;
        }
        $v = (string) ($service->getAttributes()['price_segment'] ?? '');

        return self::isValid($v) ? $v : null;
    }

    /** «от» price per person per night (2 guests in the room), USD; null when the sanatorium has no price. */
    public static function perPerson($service): ?float
    {
        $price = $service?->getAttribute('gs_from_price') ?? FromPrice::for($service);
        if ($price === null || (float) $price <= 0) {
            return null;
        }

        return FromPrice::basis($service) === FromPrice::BASIS_ROOM ? round((float) $price / 2, 2) : (float) $price;
    }

    /** Segment by price only. */
    public static function auto(?float $perPerson): ?string
    {
        if ($perPerson === null || $perPerson <= 0) {
            return null;
        }
        $t = self::thresholds();
        if ($perPerson <= $t['econom_max']) {
            return self::ECONOM;
        }

        return $perPerson <= $t['comfort_max'] ? self::COMFORT : self::PREMIUM;
    }

    /** Segment shown on the site: manual one, otherwise automatic; null when there is no price. */
    public static function of($service): ?string
    {
        if (! $service) {
            return null;
        }
        // Per-request memo by id (never set as a model attribute: the model may be saved later).
        $id = (int) ($service->id ?? 0);
        if ($id > 0 && array_key_exists($id, self::$memo)) {
            return self::$memo[$id];
        }
        $segment = self::manual($service) ?? self::auto(self::perPerson($service));
        if ($id > 0) {
            self::$memo[$id] = $segment;
        }

        return $segment;
    }

    /** «до $70 / $70–120 / от $120» for the admin and the filter hints. */
    public static function rangeText(string $key): string
    {
        $t = self::thresholds();
        $f = fn ($v) => '$' . rtrim(rtrim(number_format($v, 2, '.', ''), '0'), '.');

        return match ($key) {
            self::ECONOM => 'до ' . $f($t['econom_max']),
            self::COMFORT => $f($t['econom_max']) . '–' . $f($t['comfort_max']),
            self::PREMIUM => 'от ' . $f($t['comfort_max']),
            default => '',
        };
    }
}
