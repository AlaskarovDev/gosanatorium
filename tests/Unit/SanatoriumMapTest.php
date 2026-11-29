<?php

namespace Tests\Unit;

use App\Services\SanatoriumMap;
use PHPUnit\Framework\TestCase;

class SanatoriumMapTest extends TestCase
{
    public function test_embed_link_reads_lat_from_3d_and_lng_from_2d(): void
    {
        $url = 'https://www.google.com/maps/embed?pb=!1m18!1m12!1m3!1d2883.77!2d46.8177133758317!3d40.499747771426314!2m3!1f0';

        $this->assertSame([40.499748, 46.817713], SanatoriumMap::coords(null, null, $url));
    }

    public function test_place_link_with_3d_4d(): void
    {
        $url = 'https://www.google.com/maps/place/X/@40.5,46.8,17z/data=!3m1!4b1!4m6!3m5!1s0x0:0x0!8m2!3d40.5032!4d46.8247';

        $this->assertSame([40.5032, 46.8247], SanatoriumMap::coords('', '', $url));
    }

    public function test_at_coordinates_and_fields_win_over_link(): void
    {
        $this->assertSame([41.83, 43.38], SanatoriumMap::coords(null, null, 'https://maps.google.com/@41.83,43.38,15z'));
        $this->assertSame([42.1, 43.1], SanatoriumMap::coords('42.1', '43.1', 'https://maps.google.com/@41.83,43.38,15z'));
    }

    public function test_no_coordinates(): void
    {
        $this->assertNull(SanatoriumMap::coords(null, null, ''));
        $this->assertNull(SanatoriumMap::coords('0', '0', null));
        $this->assertNull(SanatoriumMap::coords(null, null, 'https://example.com'));
    }
}
