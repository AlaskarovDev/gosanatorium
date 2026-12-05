@extends('layout_inner_page')
@section('title')
    @php
        // Audit 06.12.2026: the stored SEO title was the script's demo text («… || Tourex- Complete Tour & Travel Booking System With Laravel»)
        $gsLegalRu = app()->getLocale() !== 'en';
        $gsLegalTitle = trim((string) ($seo_setting->seo_title ?? ''));
        $gsLegalDesc = trim(strip_tags(clean($seo_setting->seo_description ?? '')));
        if ($gsLegalTitle === '' || stripos($gsLegalTitle, 'tourex') !== false) {
            $gsLegalTitle = $gsLegalRu ? 'Политика конфиденциальности | GoSanatorium' : 'Privacy Policy | GoSanatorium';
        }
        if ($gsLegalDesc === '' || stripos($gsLegalDesc, 'tourex') !== false || stripos($gsLegalDesc, 'lorem') !== false) {
            $gsLegalDesc = $gsLegalRu ? 'Какие данные собирает GoSanatorium при бронировании санатория и консультации, зачем они нужны, кому передаются и как их удалить.' : 'What data GoSanatorium collects for sanatorium bookings and consultations, why, who receives it and how to delete it.';
        }
    @endphp
    <title>{{ $gsLegalTitle }}</title>
    <meta name="title" content="{{ $gsLegalTitle }}">
    <meta name="description" content="{{ $gsLegalDesc }}">
@endsection

@section('front-content')

      @include('breadcrumb', ['breadcrumb_plain' => true, 'breadcrumb_tag' => 'h1'])

       <section>
        <div class="td_height_100 td_height_lg_50"></div>
        <div class="container">
          <div class="row td_gap_y_50">
            <div class="col-lg-12">

              <div class="td_blog_details">

                @php
                    $gsPvHtml = (string) ($privacy_policy->description ?? '');
                    // the script's demo text (English «A Privacy Policy is a legal document…») → real policy
                    $gsPvDemo = trim(strip_tags($gsPvHtml)) === '' || stripos($gsPvHtml, 'A Privacy Policy is a legal document') !== false || stripos($gsPvHtml, 'Educve of Privacy') !== false;
                @endphp
                @if ($gsPvDemo)
                    @include('partials.legal.privacy_default')
                @else
                    {!! clean($gsPvHtml) !!}
                @endif

              </div>

            </div>

          </div>
        </div>
        <div class="td_height_100 td_height_lg_50"></div>
      </section>

@endsection
