<?php

namespace App\Http\Middleware;

use Illuminate\Cookie\Middleware\EncryptCookies as Middleware;

class EncryptCookies extends Middleware
{
    /**
     * The names of the cookies that should not be encrypted.
     *
     * @var array<int, string>
     */
    protected $except = [
        // «Приведи друга»: the referral code is public and read by the booking form script
        'gs_ref',
        'gs_ref_visit',
        // Saytın dil seçimi (JS yazır, SetLocaleFromUrl oxuyur)
        'gs_lang',
    ];
}
