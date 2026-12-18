<?php

namespace Tests\Unit;

use Carbon\Carbon;
use Modules\TourBooking\App\Models\RoomOccupancyPrice;
use Modules\TourBooking\App\Models\RoomStayTier;
use Modules\TourBooking\App\Models\Season;
use Modules\TourBooking\App\Models\ServiceFreeNightOffer;
use Modules\TourBooking\App\Models\ServiceRoom;
use Modules\TourBooking\App\Services\RoomPricing;
use Tests\TestCase;

/**
 * Maricel 7+1, 10+2, 14+3 (stays Dec 2026 – Mar 2027, bookings until 31 Dec 2026) with length-of-stay tiers
 * 3–5 / 7–10 / 11+ nights: the nights are priced at the tier of the paid nights. Runs without a database.
 */
class MaricelOfferTest extends TestCase
{
    private RoomPricing $pricing;

    protected function setUp(): void
    {
        parent::setUp();
        Carbon::setTestNow(Carbon::parse('2026-12-18 12:00', 'Asia/Baku'));
        RoomPricing::setReady(true, false, true);
        $winter = (new Season())->forceFill(['id' => 51, 'service_id' => 7, 'name' => 'Maricel зима', 'start_date' => '2026-11-01', 'end_date' => '2027-04-30', 'percentage' => 0, 'status' => true]);
        $this->pricing = new RoomPricing(collect([$winter]));
        $this->pricing->setStayDiscounts(7, collect());
        $this->pricing->setFreeNightOffers(7, collect(array_map(fn ($o) => new ServiceFreeNightOffer([
            'service_id' => 7, 'start_date' => '2026-12-01', 'end_date' => '2027-03-31', 'book_until' => '2026-12-31',
            'pay_nights' => $o[0], 'free_nights' => $o[1], 'price_season_id' => null, 'status' => true,
        ]), [[7, 1], [10, 2], [14, 3]])));
    }

    protected function tearDown(): void
    {
        Carbon::setTestNow();
        RoomPricing::setReady(null, null, null);
        parent::tearDown();
    }

    /** 2 adults (AZN for readability): 3–5 → 300, 7–10 → 250, 11+ → 220; grid row = 11+ price. */
    private function room(): ServiceRoom
    {
        $room = (new ServiceRoom())->forceFill(['id' => 70, 'service_id' => 7, 'price_per_night' => 0, 'discount_price' => 0, 'max_guests' => 2]);
        $room->setRelation('occupancyPrices', collect([new RoomOccupancyPrice(['room_id' => 70, 'season_id' => 51, 'adults' => 2, 'price' => 220])]));
        $room->setRelation('seasonPrices', collect());
        $room->setRelation('stayTiers', collect(array_map(fn ($t) => new RoomStayTier([
            'room_id' => 70, 'season_id' => 51, 'adults' => 2, 'min_nights' => $t[0], 'max_nights' => $t[1], 'price' => $t[2],
        ]), [[3, 5, 300], [7, 10, 250], [11, null, 220]])));

        return $room;
    }

    private function quote(string $in, int $nights): ?array
    {
        return $this->pricing->quote($this->room(), Carbon::parse($in), Carbon::parse($in)->addDays($nights), 2);
    }

    public function test_packages_use_the_tier_of_the_paid_nights(): void
    {
        $q = $this->quote('2027-01-10', 8);
        $this->assertSame(1750.0, $q['total']); // 7 × 250, 8th night free
        $this->assertSame('Акция 7+1: 1 ночь в подарок', $q['free_nights_offer']['label']);
        $this->assertSame(2500.0, $this->quote('2027-01-10', 12)['total']); // 10 × 250
        $this->assertSame(3080.0, $this->quote('2027-03-01', 17)['total']); // 14 × 220, last night 17 Mar
    }

    public function test_normal_price_outside_the_offer(): void
    {
        $this->assertSame(1750.0, $this->quote('2027-01-10', 7)['total']); // 7 × 250, no gift
        $this->assertArrayNotHasKey('free_nights_offer', $this->quote('2027-03-28', 8)); // ends in April
        $this->assertSame(2420.0, $this->quote('2027-01-10', 11)['total']); // 11 × 220 < 10 paid × 250
    }

    public function test_offer_ends_after_the_booking_deadline(): void
    {
        Carbon::setTestNow(Carbon::parse('2027-01-01 09:00', 'Asia/Baku'));
        $this->pricing->setFreeNightOffers(7, collect([new ServiceFreeNightOffer([
            'service_id' => 7, 'start_date' => '2026-12-01', 'end_date' => '2027-03-31', 'book_until' => '2026-12-31',
            'pay_nights' => 7, 'free_nights' => 1, 'status' => true,
        ])]));
        $this->assertArrayNotHasKey('free_nights_offer', $this->quote('2027-01-10', 8));
    }
}
