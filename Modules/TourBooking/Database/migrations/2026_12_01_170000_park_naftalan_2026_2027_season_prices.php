<?php

use Carbon\Carbon;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Facades\Storage;
use Modules\TourBooking\App\Models\RoomOccupancyPrice;
use Modules\TourBooking\App\Models\Season;
use Modules\TourBooking\App\Models\Service;
use Modules\TourBooking\App\Models\ServiceRoom;
use Modules\TourBooking\App\Services\FromPrice;
use Modules\TourBooking\App\Services\RoomPricing;

/**
 * Park Naftalan — 2026–2027 Standard therapeutic package (full daily package, per room per night).
 * Prices come in AZN and are stored in USD at 1 USD = 1.70 AZN, rounded to cents (as in the description table).
 *  - Low season: 1 November – 31 May; high season: 1 June – 31 October (own seasons of the sanatorium).
 *  - Deluxe Triple: one price for the room (1–3 guests).
 *  - Extra guest 12+ with treatment: +85 AZN per night; child 7–11 with treatment: 55 AZN.
 * Until now the booking used one price all year, so high-season nights were sold at the low-season price.
 * The description table already has these prices; only the missing high-season double prices of
 * Junior/Park Suite and the child / 12+ supplements are corrected there (old HTML saved to storage/app/backups/).
 */
return new class extends Migration
{
    private const RATE = 1.70;

    /** AZN per room per night: [single, double] for the low and the high season. */
    private const PRICES = [
        'standard' => [[110, 190], [130, 220]],
        'comfort'  => [[120, 200], [140, 230]],
        'superior' => [[130, 210], [150, 240]],
        'king'     => [[140, 220], [160, 250]],
        'triple'   => [[270, 270], [300, 300]],
        'junior'   => [[150, 230], [180, 260]],
        'park'     => [[160, 240], [190, 270]],
        'family'   => [[180, 250], [220, 300]],
    ];

    private const EXTRA_MED = 85;
    private const CHILD_MED = 55;

    public function up(): void
    {
        if (! Schema::hasTable('seasons') || ! Schema::hasColumn('seasons', 'service_id') || ! RoomPricing::tableReady()) {
            return;
        }
        $service = Service::query()->where('slug', 'park-naftalan-sanatoriy-2026')->first()
            ?: Service::query()->where('slug', 'like', '%park-naftalan%')->where('slug', 'not like', '%skidka%')->first();
        if (! $service) {
            return;
        }

        DB::transaction(function () use ($service) {
            $seasons = [];
            foreach ([
                ['lowa', 'Park Naftalan: Низкий сезон (ноя 2026 – май 2027)', '2026-11-01', '2027-05-31', '#60a5fa'],
                ['high', 'Park Naftalan: Высокий сезон (июн – окт 2027)',     '2027-06-01', '2027-10-31', '#f59e0b'],
                ['lowb', 'Park Naftalan: Низкий сезон (ноя – дек 2027)',      '2027-11-01', '2027-12-31', '#60a5fa'],
            ] as [$key, $name, $from, $to, $color]) {
                $seasons[$key] = Season::query()->firstOrCreate(
                    ['service_id' => $service->id, 'start_date' => $from, 'end_date' => $to],
                    ['name' => $name, 'percentage' => 0, 'color' => $color, 'status' => true],
                );
            }

            // Common seasons stop applying to this sanatorium: keep a base row for nights outside these dates
            // (copied from the common season of mid-December 2026 when missing).
            $pricing = new RoomPricing(Season::query()->whereNull('service_id')->orderBy('start_date')->get());
            $dec2026 = $pricing->seasonForDate(Carbon::parse('2026-12-15'));

            $rooms = ServiceRoom::query()->where('service_id', $service->id)->with(RoomPricing::eagerLoads())->get();
            foreach ($rooms as $room) {
                $type = self::typeOf((string) ($room->getAttributes()['name'] ?? ''));
                if ($type === null) {
                    continue;
                }
                $grid = $pricing->grid($room);
                $base = $grid[RoomPricing::BASE] ?? [];
                if ($dec2026 && isset($grid[$dec2026->id])) {
                    $base += $grid[$dec2026->id];
                }
                $payload = [RoomPricing::BASE => []];
                foreach ($base as $adults => $price) {
                    $payload[RoomPricing::BASE][$adults] = $price;
                }

                $maxGuests = max(2, min(RoomOccupancyPrice::MAX_ADULTS, (int) ($room->max_guests ?: 2)));
                [$low, $high] = self::PRICES[$type];
                foreach (['lowa' => $low, 'high' => $high, 'lowb' => $low] as $key => [$single, $double]) {
                    $row = [1 => self::usd($single), 2 => self::usd($double), 0 => self::usd(self::CHILD_MED)];
                    for ($a = 3; $a <= RoomOccupancyPrice::MAX_ADULTS; $a++) {
                        if ($a > $maxGuests) {
                            $row[$a] = '';
                        } elseif ($type === 'triple') {
                            $row[$a] = self::usd($double + max(0, $a - 3) * self::EXTRA_MED);
                        } else {
                            $row[$a] = self::usd($double + ($a - 2) * self::EXTRA_MED);
                        }
                    }
                    $payload[$seasons[$key]->id] = $row;
                }
                RoomPricing::syncGrid($room, $payload);
            }

            $this->fixDescription($service->id);
        });

        FromPrice::flush();
    }

    public function down(): void
    {
        // Seasons and prices stay (they are edited in admin); nothing to roll back automatically.
    }

    public static function usd(int|float $azn): float
    {
        return round($azn / self::RATE, 2);
    }

    public static function typeOf(string $name): ?string
    {
        $n = mb_strtolower($name);

        return match (true) {
            str_contains($n, 'трехмест') || str_contains($n, 'трёхмест') || str_contains($n, 'triple') => 'triple',
            str_contains($n, 'семейн') || str_contains($n, 'family')                                   => 'family',
            str_contains($n, 'парк сьют') || str_contains($n, 'park suite')                            => 'park',
            str_contains($n, 'джуниор') || str_contains($n, 'junior')                                  => 'junior',
            str_contains($n, 'king') || str_contains($n, 'кинг')                                       => 'king',
            str_contains($n, 'супериор') || str_contains($n, 'superior')                               => 'superior',
            str_contains($n, 'комфорт') || str_contains($n, 'comfort')                                 => 'comfort',
            str_contains($n, 'стандарт') || str_contains($n, 'standard')                               => 'standard',
            default => null,
        };
    }

    /** Fills the missing high-season doubles and corrects the child / 12+ supplements (plain string functions). */
    private function fixDescription(int $serviceId): void
    {
        if (! Schema::hasTable('service_translations')) {
            return;
        }
        foreach (DB::table('service_translations')->where('service_id', $serviceId)->get(['id', 'locale', 'description']) as $tr) {
            $html = (string) $tr->description;
            $new = $html;

            $high = strpos($new, 'ВЫСОКИЙ СЕЗОН');
            if ($high !== false) {
                foreach (['Junior Suite' => 260, 'Park Suite' => 270] as $room => $azn) {
                    $new = self::fillDash($new, $high, $room, '<span dir="ltr">$' . number_format(self::usd($azn), 2, '.', '') . '</span>');
                }
            }

            $new = str_replace(
                ['с медицинскими услугами +$29.41/ночь', '12+ лет: +$29.41 (без медицинских услуг)', '+$41.18 (медицинские услуги'],
                ['с медицинскими услугами +$32.35/ночь', '12+ лет: +$38.24 (без медицинских услуг)', '+$50.00 (медицинские услуги'],
                $new,
            );

            if ($new !== $html) {
                Storage::disk('local')->put('backups/park-naftalan-description-' . $tr->locale . '-' . date('Ymd-His') . '.html', $html);
                DB::table('service_translations')->where('id', $tr->id)->update(['description' => $new]);
            }
        }
    }

    /** In the row of $room after $from, replaces the first cell holding only a dash with $value. */
    private static function fillDash(string $html, int $from, string $room, string $value): string
    {
        $pos = strpos($html, $room . '</td>', $from);
        if ($pos === false) {
            return $html;
        }
        $rowEnd = strpos($html, '</tr>', $pos);
        if ($rowEnd === false) {
            return $html;
        }
        foreach (['>—</td>', '>&mdash;</td>', '>-</td>'] as $dash) {
            $cell = strpos($html, $dash, $pos);
            if ($cell !== false && $cell < $rowEnd) {
                return substr($html, 0, $cell) . '>' . $value . '</td>' . substr($html, $cell + strlen($dash));
            }
        }

        return $html;
    }
};
