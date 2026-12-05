<?php

namespace Tests\Unit;

use Carbon\Carbon;
use Modules\TourBooking\App\Models\RoomStayTier;
use Modules\TourBooking\App\Models\Season;
use Modules\TourBooking\App\Models\ServiceRoom;
use Modules\TourBooking\App\Services\RoomPricing;
use Tests\TestCase;

/** Maricel 2026–2027 price list (migration 2026_12_05_120000): AZN → whole USD at 1.70, tiers 3–5 / 7–10 / 11+. */
class MaricelPricesTest extends TestCase
{
    private RoomPricing $pricing;

    private object $migration;

    protected function setUp(): void
    {
        parent::setUp();
        RoomPricing::setReady(false, false, true);
        $this->migration = require base_path('Modules/TourBooking/Database/migrations/2026_12_05_120000_maricel_naftalan_2026_2027_prices.php');
        $winter = (new Season())->forceFill(['id' => 1, 'service_id' => 7, 'start_date' => '2026-11-01', 'end_date' => '2027-04-30', 'percentage' => 0, 'status' => true]);
        $summer = (new Season())->forceFill(['id' => 2, 'service_id' => 7, 'start_date' => '2027-05-01', 'end_date' => '2027-10-31', 'percentage' => 0, 'status' => true]);
        $this->pricing = new RoomPricing(collect([$winter, $summer]));
        $this->pricing->today = Carbon::parse('2026-12-05');
    }

    protected function tearDown(): void
    {
        RoomPricing::setReady(null, null, null);
        parent::tearDown();
    }

    private function room(): ServiceRoom
    {
        $tiers = [];
        foreach (['winter' => 1, 'summer' => 2] as $key => $seasonId) {
            foreach ($this->migration::PRICES[$key] as $adults => $prices) {
                foreach ([[3, 5], [7, 10], [11, null]] as $i => [$min, $max]) {
                    $tiers[] = new RoomStayTier(['room_id' => 290, 'season_id' => $seasonId, 'adults' => $adults, 'min_nights' => $min, 'max_nights' => $max, 'price' => $this->migration::usd($prices[$i])]);
                }
            }
        }
        $room = (new ServiceRoom())->forceFill(['id' => 290, 'service_id' => 7, 'price_per_night' => 0, 'discount_price' => 0, 'max_guests' => 4]);
        $room->setRelation('occupancyPrices', collect());
        $room->setRelation('seasonPrices', collect());
        $room->setRelation('stayTiers', collect($tiers));
        $this->pricing->setStayDiscounts(7, collect());

        return $room;
    }

    private function total(string $in, int $nights, int $adults): ?float
    {
        $q = $this->pricing->quote($this->room(), Carbon::parse($in), Carbon::parse($in)->addDays($nights), $adults, 0);

        return $q ? $q['total'] : null;
    }

    public function test_usd_conversion_matches_price_list(): void
    {
        $this->assertSame(138.0, $this->migration::usd(235));
        $this->assertSame(118.0, $this->migration::usd(200));
        $this->assertSame(329.0, $this->migration::usd(560));
    }

    public function test_winter_tiers(): void
    {
        $this->assertSame(3.0 * 176, $this->total('2027-01-10', 3, 2));   // 300 AZN
        $this->assertSame(7.0 * 147, $this->total('2027-01-10', 7, 2));   // 250 AZN
        $this->assertSame(11.0 * 129, $this->total('2027-01-10', 11, 2)); // 220 AZN
        $this->assertSame(10.0 * 124, $this->total('2027-01-10', 10, 1)); // 210 AZN
        $this->assertNull($this->total('2027-01-10', 6, 2));               // 6 nights: not in the list
    }

    public function test_summer_tiers(): void
    {
        $this->assertSame(7.0 * 159, $this->total('2027-06-01', 7, 2));   // 270 AZN
        $this->assertSame(11.0 * 271, $this->total('2027-06-01', 11, 4)); // 460 AZN
    }
}
