<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Facades\Storage;
use Modules\TourBooking\App\Models\Season;
use Modules\TourBooking\App\Models\Service;
use Modules\TourBooking\App\Models\ServiceFreeNightOffer;
use Modules\TourBooking\App\Services\FromPrice;

/**
 * Sun City Hotel & Spa Naftalan — offer 5 January – 28 February 2027: 6+1, 8+2, 10+3 nights
 * (pay 6/8/10 nights, 1/2/3 nights free) at the high season 2027 prices; plus 2 Salt Room visits as a gift.
 * The site applies the offer when the whole stay is inside these dates and it is cheaper than the normal price.
 * A block about the offer is added above the «Цены 2027 — Sun City» table of the description.
 */
return new class extends Migration
{
    private const MARK = 'Акция 6+1, 8+2, 10+3';

    public function up(): void
    {
        if (! Schema::hasTable('service_free_night_offers') || ! Schema::hasColumn('seasons', 'service_id')) {
            return;
        }
        $service = Service::query()->where('slug', 'sun-city-hotel-spa-naftalan-lechenie-2026')->first()
            ?: Service::query()->where('slug', 'like', '%sun-city%')->where('slug', 'not like', '%skidka%')->first();
        if (! $service) {
            return;
        }
        $high = Season::query()->where('service_id', $service->id)
            ->whereDate('start_date', '2027-06-01')->whereDate('end_date', '2027-10-31')->first();

        DB::transaction(function () use ($service, $high) {
            foreach ([[6, 1], [8, 2], [10, 3]] as [$pay, $free]) {
                ServiceFreeNightOffer::query()->updateOrCreate(
                    ['service_id' => $service->id, 'start_date' => '2027-01-05', 'end_date' => '2027-02-28', 'pay_nights' => $pay, 'free_nights' => $free],
                    ['price_season_id' => $high?->id, 'note' => 'Sun City: акция ' . $pay . '+' . $free . ' (5 янв – 28 фев 2027, цены высокого сезона)', 'status' => true],
                );
            }
            $this->addDescriptionBlock($service->id);
        });

        FromPrice::flush();
    }

    public function down(): void
    {
        // The offer is switched off in the database (status = 0) or ends by itself on 28 February 2027.
    }

    private function addDescriptionBlock(int $serviceId): void
    {
        if (! Schema::hasTable('service_translations')) {
            return;
        }
        $columns = ['description'];
        if (Schema::hasColumn('service_translations', 'short_description')) {
            $columns[] = 'short_description';
        }
        foreach (DB::table('service_translations')->where('service_id', $serviceId)->get(array_merge(['id', 'locale'], $columns)) as $tr) {
            foreach ($columns as $column) {
                $html = (string) $tr->{$column};
                if ($html === '' || str_contains($html, self::MARK)) {
                    continue;
                }
                $marker = strpos($html, 'Цены 2027 — Sun City');
                if ($marker === false) {
                    continue;
                }
                $start = strrpos(substr($html, 0, $marker), '<h');
                if ($start === false || $marker - $start > 50) {
                    continue;
                }
                Storage::disk('local')->put('backups/sun-city-offer-' . $column . '-' . $tr->locale . '-' . date('Ymd-His') . '.html', $html);
                DB::table('service_translations')->where('id', $tr->id)
                    ->update([$column => substr($html, 0, $start) . self::blockHtml() . substr($html, $start)]);
            }
        }
    }

    public static function blockHtml(): string
    {
        $usd = fn (int|float $azn) => '<span dir="ltr">$' . number_format(round($azn / 1.70, 2), 2, '.', '') . '</span>';

        return '<div class="gs-offer" style="border:2px solid #f59e0b;border-radius:10px;padding:14px 16px;margin:0 0 18px">'
            . '<h3>' . self::MARK . ' — 5 января – 28 февраля 2027</h3>'
            . '<ul>'
            . '<li><strong>6 + 1</strong> — оплачиваете 6 ночей, 1 ночь в подарок</li>'
            . '<li><strong>8 + 2</strong> — оплачиваете 8 ночей, 2 ночи в подарок</li>'
            . '<li><strong>10 + 3</strong> — оплачиваете 10 ночей, 3 ночи в подарок</li>'
            . '</ul>'
            . '<p>Акция действует по ценам высокого сезона 2027 года. Пример: стандартный номер (Superior) для двух человек — '
            . $usd(251) . ' за ночь; 6 ночей × ' . $usd(251) . ' = ' . $usd(1506) . ', гость проживает 7 ночей, оплачивая только 6.</p>'
            . '<p>В подарок от отеля — 2 посещения соляной комнаты (Salt Room).</p>'
            . '<p><small>При выборе дат с 5 января по 28 февраля 2027 года (от 7 ночей) цена со скидкой рассчитывается автоматически.</small></p>'
            . '</div>';
    }
};
