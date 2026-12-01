<?php

namespace Tests\Unit;

use Carbon\Carbon;
use Modules\TourBooking\App\Models\RoomOccupancyPrice;
use Modules\TourBooking\App\Models\Season;
use Modules\TourBooking\App\Models\ServiceRoom;
use Modules\TourBooking\App\Services\RoomPricing;
use Tests\TestCase;

/** Gold Naftalan: New Year nights 30.12–02.01 priced separately inside the «1+1» promotion. Without a database. */
class GoldNaftalanNewYearPricingTest extends TestCase
{
    private RoomPricing $pricing;

    protected function setUp(): void
    {
        parent::setUp();
        RoomPricing::setReady(true, false, false);
        $s = fn ($id, $a, $b) => (new Season())->forceFill(['id' => $id, 'service_id' => 7, 'name' => "s$id", 'start_date' => $a, 'end_date' => $b, 'percentage' => 0, 'status' => true]);
        $this->pricing = new RoomPricing(collect([$s(1, '2026-12-01', '2026-12-29'), $s(3, '2026-12-30', '2027-01-02'), $s(4, '2027-01-03', '2027-03-10')]));
        $this->pricing->today = Carbon::parse('2026-12-02');
        $this->pricing->setStayDiscounts(7, collect());
    }

    protected function tearDown(): void
    {
        RoomPricing::setReady(null, null, null);
        parent::tearDown();
    }

    private function standard(): ServiceRoom
    {
        $rows = [[1, 1, 71], [1, 2, 92], [3, 1, 118], [3, 2, 206], [4, 1, 71], [4, 2, 92]];
        $room = (new ServiceRoom())->forceFill(['id' => 1, 'service_id' => 7, 'price_per_night' => 0, 'discount_price' => 0, 'max_guests' => 3]);
        $room->setRelation('occupancyPrices', collect(array_map(fn ($r) => new RoomOccupancyPrice(['room_id' => 1, 'season_id' => $r[0], 'adults' => $r[1], 'price' => $r[2]]), $rows)));
        $room->setRelation('seasonPrices', collect());
        $room->setRelation('stayTiers', collect());

        return $room;
    }

    public function test_new_year_nights_use_new_year_price(): void
    {
        $room = $this->standard();
        // 27, 28, 29 Dec «1+1» (92) + 30, 31 Dec, 1, 2 Jan New Year (206)
        $q = $this->pricing->quote($room, Carbon::parse('2026-12-27'), Carbon::parse('2027-01-03'), 2);
        $this->assertSame(3 * 92 + 4 * 206.0, (float) $q['total']);
        // after New Year back to «1+1»
        $q = $this->pricing->quote($room, Carbon::parse('2027-01-03'), Carbon::parse('2027-01-10'), 1);
        $this->assertSame(7 * 71.0, (float) $q['total']);
    }
}
