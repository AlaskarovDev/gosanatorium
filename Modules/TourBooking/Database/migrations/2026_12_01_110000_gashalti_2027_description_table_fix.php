<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Modules\TourBooking\App\Models\ServiceRoom;
use Modules\TourBooking\App\Services\FromPrice;
use Modules\TourBooking\App\Services\RoomPricing;

/**
 * Fix of 2026_12_01_100000: preg_replace read «$100» in the table as a back-reference, so prices lost digits.
 * Rewrites the 2027 block (heading … </ul>) with plain string functions.
 * Also: Gashalti rooms without a 1-guest base price (nights before 2027) get the 2026 single price
 * that was published in the old description table (Season 1: 91 / 118 / 141 / 156 / 241 USD).
 */
return new class extends Migration
{
    private const SLUG = 'gashalti-health-hotel-naftalan-2026';

    private const SINGLE_2026 = ['standard' => 91, 'junior' => 118, 'deluxe' => 141, 'premium' => 156, 'royal' => 241];

    public function up(): void
    {
        $serviceId = DB::table('services')->where('slug', self::SLUG)->value('id');
        if (! $serviceId) {
            return;
        }
        $prev = require __DIR__ . '/2026_11_30_100100_gashalti_2027_season_prices.php';
        $table = $prev::tableHtml();

        if (Schema::hasTable('service_translations')) {
            foreach (DB::table('service_translations')->where('service_id', $serviceId)->get(['id', 'description']) as $tr) {
                $html = (string) $tr->description;
                $start = strpos($html, '<h3 class="mt-3">Цены 2027');
                $end = $start === false ? false : strpos($html, '</ul>', $start);
                if ($start === false || $end === false) {
                    continue;
                }
                $new = substr($html, 0, $start) . $table . substr($html, $end + strlen('</ul>'));
                DB::table('service_translations')->where('id', $tr->id)->update(['description' => $new]);
            }
        }

        if (RoomPricing::tableReady()) {
            $pricing = new RoomPricing();
            foreach (ServiceRoom::query()->where('service_id', $serviceId)->with(RoomPricing::eagerLoads())->get() as $room) {
                $n = mb_strtolower((string) ($room->getAttributes()['name'] ?? ''));
                $type = match (true) {
                    str_contains($n, 'royal') || str_contains($n, 'вилла') => 'royal',
                    str_contains($n, 'premium') || str_contains($n, 'премиум') => 'premium',
                    str_contains($n, 'deluxe') || str_contains($n, 'делюкс') => 'deluxe',
                    str_contains($n, 'junior') || str_contains($n, 'джуниор') => 'junior',
                    str_contains($n, 'standard') || str_contains($n, 'стандарт') => 'standard',
                    default => null,
                };
                if ($type === null || isset($pricing->grid($room)[RoomPricing::BASE][1])) {
                    continue;
                }
                RoomPricing::syncGrid($room, [RoomPricing::BASE => [1 => self::SINGLE_2026[$type]]]);
            }
        }

        FromPrice::flush();
    }

    public function down(): void
    {
    }
};
