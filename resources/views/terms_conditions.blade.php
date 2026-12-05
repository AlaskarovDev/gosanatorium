@extends('layout_inner_page')
@section('title')
    @php
        // Audit 06.12.2026: the stored SEO title was the script's demo text («… || Tourex- Complete Tour & Travel Booking System With Laravel»)
        $gsLegalRu = app()->getLocale() !== 'en';
        $gsLegalTitle = trim((string) ($seo_setting->seo_title ?? ''));
        $gsLegalDesc = trim(strip_tags(clean($seo_setting->seo_description ?? '')));
        if ($gsLegalTitle === '' || stripos($gsLegalTitle, 'tourex') !== false) {
            $gsLegalTitle = $gsLegalRu ? 'Условия использования сайта | GoSanatorium' : 'Terms of Use | GoSanatorium';
        }
        if ($gsLegalDesc === '' || stripos($gsLegalDesc, 'tourex') !== false || stripos($gsLegalDesc, 'lorem') !== false) {
            $gsLegalDesc = $gsLegalRu ? 'Условия использования сайта GoSanatorium: бронирование санаториев, оплата при заселении, отмена, ответственность сторон.' : 'GoSanatorium terms of use: sanatorium bookings, payment at check-in, cancellation, liability.';
        }
    @endphp
    <title>{{ $gsLegalTitle }}</title>
    <meta name="title" content="{{ $gsLegalTitle }}">
    <meta name="description" content="{{ $gsLegalDesc }}">
@endsection

@section('front-content')

  @include('breadcrumb', ['breadcrumb_tag' => 'h1'])

    <section>
      <div class="td_height_100 td_height_lg_50"></div>
        <div class="container">
          <div class="row td_gap_y_50">
            <div class="col-lg-12">
              <div class="td_blog_details">

                {!! clean($terms_conditions->description) !!}

              </div>
            </div>

          </div>
        </div>
      <div class="td_height_100 td_height_lg_50"></div>
  </section>

@endsection


