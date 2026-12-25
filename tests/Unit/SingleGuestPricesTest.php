<?php

namespace Tests\Unit;

use Carbon\Carbon;
use Modules\TourBooking\App\Models\RoomOccupancyPrice;
use Modules\TourBooking\App\Models\Season;
use Modules\TourBooking\App\Models\ServiceRoom;
use Modules\TourBooking\App\Services\RoomPricing;
use Tests\TestCase;

/** 1-guest price for nights outside the 2027 seasons (migration 2026_12_25_120000). Without a database. */
class SingleGuestPricesTest extends TestCase
{
    private object $migration;

    protected function setUp(): void
    {
        parent::setUp();
        $this->migration = require base_path('Modules/TourBooking/Database/migrations/2026_12_25_120000_single_guest_prices.php');
    }

    protected function tearDown(): void
    {
        RoomPricing::setReady(null, null, null);
        parent::tearDown();
    }

    public function test_single_price_keeps_the_single_reduction_of_the_first_2027_season(): void
    {
        // Chinar Standard: 2026 base 2 guests $162; Season 1 2027: 1 guest $103, 2 guests $174 → reduction $71
        $this->assertSame(91.0, $this->migration::derivedSingle([2 => 162.0], [1 => 103.0, 2 => 174.0]));
    }

    public function test_room_price_rooms_charge_one_guest_the_room_price(): void
    {
        // Borjomi Palace double / Sun City triple: one price for the room
        $this->assertSame(150.0, $this->migration::derivedSingle([2 => 150.0], [1 => 170.0, 2 => 170.0]));
        $this->assertSame(166.0, $this->migration::derivedSingle([2 => 166.0], [1 => 182.35, 2 => 182.35, 3 => 182.35]));
    }

    public function test_nothing_is_guessed_or_overwritten(): void
    {
        $this->assertNull($this->migration::derivedSingle([1 => 91.0, 2 => 147.0], [1 => 100.0, 2 => 159.0]), 'existing price stays');
        $this->assertNull($this->migration::derivedSingle([2 => 138.0], [3 => 138.0]), 'no 1-guest price in the price list');
        $this->assertNull($this->migration::derivedSingle([3 => 138.0], [1 => 71.0, 2 => 92.0]), 'no 2-guest price to start from');
        $this->assertNull($this->migration::derivedSingle([2 => 50.0], [1 => 10.0, 2 => 100.0]), 'never zero or negative');
    }

    public function test_one_guest_gets_a_price_for_a_stay_over_new_year_and_discounts_apply_once(): void
    {
        RoomPricing::setReady(true, false, false);
        $season = (new Season())->forceFill(['id' => 13, 'service_id' => 5, 'name' => 'S1', 'start_date' => '2027-01-01', 'end_date' => '2027-04-30', 'percentage' => 0, 'status' => true]);
        $pricing = new RoomPricing(collect([$season]));
        $pricing->today = Carbon::parse('2026-12-25');
        $pricing->setStayDiscounts(5, collect());

        $rows = [[null, 2, 162], [null, 1, 91], [13, 1, 103], [13, 2, 174]];
        // room discount 10%: applied once to every night, for 1 guest as for 2
        $room = (new ServiceRoom())->forceFill(['id' => 202, 'service_id' => 5, 'price_per_night' => 100, 'discount_price' => 90, 'max_guests' => 2]);
        $room->setRelation('occupancyPrices', collect(array_map(fn ($r) => new RoomOccupancyPrice(['room_id' => 202, 'season_id' => $r[0], 'adults' => $r[1], 'price' => $r[2]]), $rows)));
        $room->setRelation('seasonPrices', collect());

        $q = $pricing->quote($room, Carbon::parse('2026-12-27'), Carbon::parse('2027-01-03'), 1);
        $this->assertNotNull($q);
        // 5 nights × 91 + 2 nights × 103 = 661 list, −10% once = 594.90
        $this->assertSame(661.0, $q['list_total']);
        $this->assertSame(594.9, $q['total']);
    }
}
