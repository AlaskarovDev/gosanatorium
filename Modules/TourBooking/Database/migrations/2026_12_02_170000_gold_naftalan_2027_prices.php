<?php

use Carbon\Carbon;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Facades\Storage;
use Modules\TourBooking\App\Models\Season;
use Modules\TourBooking\App\Models\Service;
use Modules\TourBooking\App\Models\ServiceRoom;
use Modules\TourBooking\App\Services\FromPrice;
use Modules\TourBooking\App\Services\RoomPricing;

/**
 * Gold Naftalan Hotel & Spa 5★ — prices with treatment (Medical package: room, 3 meals, treatment), per room per night.
 * AZN → USD at 1.70, rounded to whole dollars. Own seasons of the sanatorium:
 *  - 01.12.2026–10.03.2027: promotion «1+1» (second guest free), minimum 7 nights:
 *      Standard 1 guest 120, 2 guests 156; Suite 1 guest 200, 2 guests 250;
 *      3–4 guests in one room 78 per guest (Standard 3 = 234, Superior 3 = 234, Superior 4 = 312).
 *      Deluxe 94 m² is not in the promotion: Medical package price (3 guests 480, 6 guests 600).
 *  - 11.03.2027–31.12.2027: Medical package price list (the «2026 May–December» list, kept for 2027):
 *      Standard 156/240, Superior triple 360, Superior quadruple 480, Suite French 228/348, Deluxe 480 (3) / 600 (6);
 *      child 7–11 with treatment and extra bed 50.
 * Guest counts without a price in the lists stay «price on request» (no guessing).
 * Only the price-list terms apply: room discounts, date discounts, stay discounts and free-night offers of
 * Gold Naftalan are switched off. «от» = the cheapest room price (Standard, 1 guest, «1+1»).
 * The old «май – октябрь» price block of the short description is replaced. Old values → storage/app/backups/.
 */
return new class extends Migration
{
    private const SLUG = 'gold-naftalan-hotel-spa-2026';

    private const RATE = 1.70;

    private const BACKUP = 'backups/gold-naftalan-2027-prices.json';

    /** AZN per room per night by number of adults: [«1+1» until 10.03.2027, Medical from 11.03.2027]. */
    private const PRICES = [
        'standard'  => ['Двухместный Стандарт (23 м²)',  [1 => 120, 2 => 156, 3 => 234], [1 => 156, 2 => 240]],
        'superior3' => ['3-местный Супериор (40 м²)',    [3 => 234],                     [3 => 360]],
        'superior4' => ['4-местный Супериор (40 м²)',    [3 => 234, 4 => 312],           [4 => 480]],
        'suite'     => ['Сьют (56 м²)',                  [1 => 200, 2 => 250],           [1 => 228, 2 => 348]],
        'deluxe'    => ['Делюкс (94 м²)',                [3 => 480, 6 => 600],           [3 => 480, 6 => 600]],
    ];

    private const CHILD_MED = 50;

    public function up(): void
    {
        if (! Schema::hasTable('seasons') || ! Schema::hasColumn('seasons', 'service_id') || ! RoomPricing::tableReady()) {
            return;
        }
        $service = Service::query()->where('slug', self::SLUG)->first()
            ?: Service::query()->where('slug', 'like', '%gold-naftalan%')->where('slug', 'not like', '%skidka%')->first();
        if (! $service) {
            return;
        }

        $backup = ['service_id' => $service->id, 'rooms' => [], 'date_discounts' => [], 'stay_discounts' => [], 'free_nights' => []];

        DB::transaction(function () use ($service, &$backup) {
            $promo = Season::query()->firstOrCreate(
                ['service_id' => $service->id, 'start_date' => '2026-12-01', 'end_date' => '2027-03-10'],
                ['name' => 'Gold Naftalan: акция 1+1 (до 10.03.2027)', 'percentage' => 0, 'color' => '#ef4444', 'status' => true],
            );
            $medical = Season::query()->firstOrCreate(
                ['service_id' => $service->id, 'start_date' => '2027-03-11', 'end_date' => '2027-12-31'],
                ['name' => 'Gold Naftalan: Medical 2027', 'percentage' => 0, 'color' => '#10b981', 'status' => true],
            );

            $rooms = ServiceRoom::query()->where('service_id', $service->id)->get();
            foreach ($rooms as $room) {
                $type = self::typeOf((string) ($room->getAttributes()['name'] ?? ''), (int) ($room->max_guests ?? 0));
                if ($type === null) {
                    continue;
                }
                [, $p1, $p2] = self::PRICES[$type];
                $rowPromo = [];
                $rowMed = [0 => self::usd(self::CHILD_MED)];
                for ($a = 1; $a <= 6; $a++) {
                    $rowPromo[$a] = isset($p1[$a]) ? self::usd($p1[$a]) : '';
                    $rowMed[$a] = isset($p2[$a]) ? self::usd($p2[$a]) : '';
                }
                RoomPricing::syncGrid($room, [$promo->id => $rowPromo, $medical->id => $rowMed]);

                if ($room->discount_price && (float) $room->discount_price > 0) {
                    $backup['rooms'][] = ['id' => $room->id, 'discount_price' => $room->getRawOriginal('discount_price')];
                    DB::table('service_rooms')->where('id', $room->id)->update(['discount_price' => null]);
                }
            }

            foreach (['service_date_discounts' => 'date_discounts', 'service_stay_discounts' => 'stay_discounts', 'service_free_night_offers' => 'free_nights'] as $table => $key) {
                if (! Schema::hasTable($table)) {
                    continue;
                }
                $ids = DB::table($table)->where('service_id', $service->id)->where('status', true)->pluck('id')->all();
                $backup[$key] = $ids;
                if ($ids !== []) {
                    DB::table($table)->whereIn('id', $ids)->update(['status' => false]);
                }
            }

            if (Schema::hasColumn('services', 'min_stay_nights')) {
                DB::table('services')->where('id', $service->id)->update(['min_stay_nights' => 7]);
            }

            $this->replacePriceBlock($service->id);
        });

        // «от»: cheapest room price (computed after the new grid), whole dollars.
        FromPrice::flush();
        $service->refresh();
        $min = FromPrice::roomMin($service);
        if ($min !== null && $min > 0) {
            $backup['service'] = [
                'price_per_person' => $service->getRawOriginal('price_per_person'),
                'full_price' => $service->getRawOriginal('full_price'),
                'discount_price' => $service->getRawOriginal('discount_price'),
            ];
            if ($service->is_per_person && (float) $service->price_per_person > 0) {
                $service->price_per_person = $min;
            } else {
                $service->full_price = $min;
                $service->discount_price = null;
            }
            $service->saveQuietly();
        }

        Storage::disk('local')->put(self::BACKUP, json_encode($backup, JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE));
        FromPrice::flush();
    }

    public function down(): void
    {
        if (! Storage::disk('local')->exists(self::BACKUP)) {
            return;
        }
        $b = json_decode((string) Storage::disk('local')->get(self::BACKUP), true) ?: [];
        foreach ($b['rooms'] ?? [] as $room) {
            DB::table('service_rooms')->where('id', $room['id'])->update(['discount_price' => $room['discount_price']]);
        }
        foreach (['service_date_discounts' => 'date_discounts', 'service_stay_discounts' => 'stay_discounts', 'service_free_night_offers' => 'free_nights'] as $table => $key) {
            if (! empty($b[$key])) {
                DB::table($table)->whereIn('id', $b[$key])->update(['status' => true]);
            }
        }
        if (! empty($b['service'])) {
            DB::table('services')->where('id', $b['service_id'])->update($b['service']);
        }
        // Seasons and grid prices stay (edited in admin); old description HTML is in storage/app/backups/.
        FromPrice::flush();
    }

    public static function usd(int|float $azn): float
    {
        return (float) round($azn / self::RATE);
    }

    public static function typeOf(string $name, int $maxGuests = 0): ?string
    {
        $n = mb_strtolower($name);

        return match (true) {
            str_contains($n, 'deluxe') || str_contains($n, 'делюкс') || str_contains($n, 'дэлюкс') => 'deluxe',
            str_contains($n, 'suite') || str_contains($n, 'сьют') || str_contains($n, 'люкс')      => 'suite',
            str_contains($n, 'superior') || str_contains($n, 'супериор')                            => (str_contains($n, '4') || $maxGuests >= 4) ? 'superior4' : 'superior3',
            str_contains($n, 'standard') || str_contains($n, 'стандарт')                            => 'standard',
            default => null,
        };
    }

    private function replacePriceBlock(int $serviceId): void
    {
        foreach (['short_description', 'description'] as $column) {
            if (! Schema::hasColumn('service_translations', $column)) {
                continue;
            }
            foreach (DB::table('service_translations')->where('service_id', $serviceId)->get(['id', 'locale', $column]) as $tr) {
                $html = (string) $tr->{$column};
                if (str_contains($html, 'gs-gold-prices-2027')) {
                    continue;
                }
                $mark = mb_strpos($html, 'Цены Gold Naftalan 5★');
                if ($mark === false) {
                    continue;
                }
                $start = mb_strrpos(mb_substr($html, 0, $mark), '<h3');
                $autumn = mb_strpos($html, '🍂', $mark);
                $end = $autumn === false ? false : mb_strrpos(mb_substr($html, 0, $autumn), '<h3');
                if ($start === false || $end === false || $end <= $start) {
                    continue;
                }
                Storage::disk('local')->put('backups/gold-naftalan-2027-' . $column . '-' . $tr->locale . '-' . date('Ymd-His') . '.html', $html);
                DB::table('service_translations')->where('id', $tr->id)
                    ->update([$column => mb_substr($html, 0, $start) . self::tableHtml() . mb_substr($html, $end)]);
            }
        }
    }

    public static function tableHtml(): string
    {
        $td = 'style="text-align:center;padding:6px 10px;white-space:nowrap"';
        $tl = 'style="text-align:left;padding:6px 10px"';
        $h = '<h3 class="mt-3 gs-gold-prices-2027">💰 Цены Gold Naftalan 5★ — Medical пакет</h3>'
            . '<p>Цена за номер за ночь: проживание, 3-разовое питание и лечение. Минимум 7 ночей.</p>'
            . '<div style="overflow-x:auto"><table class="gs-price-table" style="width:100%;border-collapse:collapse">'
            . '<tr><th ' . $tl . '>Категория номера</th>'
            . '<th ' . $td . '>Акция «1+1»<br><small>до 10 марта 2027</small></th>'
            . '<th ' . $td . '>С 11 марта 2027</th></tr>';
        foreach (self::PRICES as [$name, $p1, $p2]) {
            $h .= '<tr><td ' . $tl . '>' . e($name) . '</td>'
                . '<td ' . $td . '>' . self::cell($p1) . '</td>'
                . '<td ' . $td . '>' . self::cell($p2) . '</td></tr>';
        }
        $h .= '</table></div>'
            . '<p><small>Акция «1+1»: 3–4 человека в одном номере — $' . (int) self::usd(78) . ' с человека за ночь. '
            . 'Ребёнок 7–11 лет с лечением на доп. кровати — $' . (int) self::usd(self::CHILD_MED) . ' за ночь (с 11 марта 2027).</small></p>';

        return $h;
    }

    /** «1 гость $71 · 2 гостя $92» */
    private static function cell(array $prices): string
    {
        $parts = [];
        foreach ($prices as $guests => $azn) {
            $word = $guests === 1 ? 'гость' : ($guests <= 4 ? 'гостя' : 'гостей');
            $parts[] = $guests . ' ' . $word . ' $' . (int) self::usd($azn);
        }

        return implode('<br>', $parts);
    }
};
