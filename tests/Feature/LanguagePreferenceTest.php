<?php

namespace Tests\Feature;

use Tests\TestCase;

/** Seçilmiş dil (gs_lang) ana səhifədə və köhnə /ru linklərində yadda qalır. */
class LanguagePreferenceTest extends TestCase
{
    public function test_root_without_choice_goes_to_ru(): void
    {
        $this->get('/')->assertStatus(301)->assertRedirect('/ru');
    }

    public function test_root_with_chosen_language_opens_that_language(): void
    {
        $this->withUnencryptedCookie('gs_lang', 'az')->get('/')->assertStatus(302)->assertRedirect('/az');
    }

    public function test_ru_link_while_browsing_az_returns_to_az(): void
    {
        $this->withUnencryptedCookie('gs_lang', 'az')
            ->withHeader('Referer', url('/az/sanatoriyi'))
            ->get('/ru/transfer?x=1')
            ->assertStatus(302)
            ->assertRedirect(url('/az/transfer?x=1'));
    }

    public function test_unknown_cookie_value_is_ignored(): void
    {
        $this->withUnencryptedCookie('gs_lang', 'xx')->get('/')->assertStatus(301)->assertRedirect('/ru');
    }

    public function test_direct_open_of_ru_with_chosen_language_returns_to_it(): void
    {
        $this->withUnencryptedCookie('gs_lang', 'az')->get('/ru')->assertStatus(302)->assertRedirect(url('/az'));
    }

    public function test_chosen_ru_stays_ru(): void
    {
        $this->withUnencryptedCookie('gs_lang', 'ru')->get('/')->assertStatus(301)->assertRedirect('/ru');
    }
}
