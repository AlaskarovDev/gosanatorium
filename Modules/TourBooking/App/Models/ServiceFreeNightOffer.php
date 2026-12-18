<?php

declare(strict_types=1);

namespace Modules\TourBooking\App\Models;

use Carbon\CarbonInterface;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * «Ночи в подарок» offer of a sanatorium (6+1, 8+2, 10+3 …): when every night of the stay is inside
 * [start_date, end_date] and the stay has at least pay_nights + free_nights nights, free_nights of them are free.
 * The nights are priced at the season price_season_id (e.g. high season); null = each night's own season.
 * One offer per booking (the one with the most free nights); RoomPricing::quote() uses it only when it is
 * cheaper for the guest than the normal price.
 *
 * @property int $service_id
 * @property int $pay_nights
 * @property int $free_nights
 * @property int|null $price_season_id
 * @property \Carbon\Carbon|null $book_until last day the offer can be booked (Maricel: bookings until 31 Dec), null = no limit
 * @property bool $status
 */
final class ServiceFreeNightOffer extends Model
{
    protected $table = 'service_free_night_offers';

    protected $fillable = ['service_id', 'start_date', 'end_date', 'pay_nights', 'free_nights', 'price_season_id', 'with_date_discount', 'book_until', 'note', 'status'];

    protected $casts = [
        'service_id'      => 'integer',
        'start_date'      => 'date',
        'end_date'        => 'date',
        'pay_nights'      => 'integer',
        'free_nights'     => 'integer',
        'price_season_id' => 'integer',
        'status'          => 'boolean',
        'with_date_discount' => 'boolean',
        'book_until'      => 'date',
    ];

    public function service(): BelongsTo
    {
        return $this->belongsTo(Service::class, 'service_id');
    }

    /** Stay from $checkIn for $nights nights is inside the dates and long enough. */
    public function matches(CarbonInterface $checkIn, int $nights): bool
    {
        if (! $this->status || $this->free_nights < 1 || $nights < $this->pay_nights + $this->free_nights) {
            return false;
        }
        if (! $this->bookable()) {
            return false;
        }
        $first = $checkIn->toDateString();
        $last = $checkIn->copy()->addDays($nights - 1)->toDateString();

        return $this->start_date->toDateString() <= $first && $this->end_date->toDateString() >= $last;
    }

    /** Can still be booked today (Baku time): book_until is empty or not passed yet. */
    public function bookable(): bool
    {
        return $this->book_until === null || $this->book_until->toDateString() >= now('Asia/Baku')->toDateString();
    }

    /** «Акция 6+1: 1 ночь в подарок» */
    public function label(): string
    {
        $n = $this->free_nights;
        $word = ($n % 10 === 1 && $n % 100 !== 11) ? 'ночь'
            : (in_array($n % 10, [2, 3, 4], true) && ! in_array($n % 100, [12, 13, 14], true) ? 'ночи' : 'ночей');

        return 'Акция ' . $this->pay_nights . '+' . $n . ': ' . $n . ' ' . $word . ' в подарок';
    }
}
