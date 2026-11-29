{{-- NEW YEAR MODE: printed only while the mode is active (Admin → Website Setup → New Year mode) --}}
@if (\App\Services\NewYearMode::isActive())
    <script>document.documentElement.classList.add('ny-on')</script>
    <link rel="stylesheet" href="{{ \App\Services\NewYearMode::asset('newyear/ny.css') }}">
    <script src="{{ \App\Services\NewYearMode::asset('newyear/ny.js') }}" defer @if (\App\Services\NewYearMode::mode() === 'auto') data-end="{{ \App\Services\NewYearMode::end()->toDateString() }}" @endif></script>
    <script src="{{ \App\Services\NewYearMode::asset('newyear/ny-music.js') }}" defer data-src="{{ \App\Services\NewYearMode::asset('newyear/carol-of-the-bells.mp3') }},{{ \App\Services\NewYearMode::asset('newyear/jingle-bells.mp3') }},{{ \App\Services\NewYearMode::asset('newyear/deck-the-halls.mp3') }},{{ \App\Services\NewYearMode::asset('newyear/we-wish-you-a-merry-christmas.mp3') }}"></script>
@endif
