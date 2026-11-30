@extends('admin.master_layout')
@section('title')<title>Приведи друга</title>@endsection
@section('body-header')<h3 class="crancy-header__title m-0">Приведи друга</h3>@endsection
@section('body-content')
@include('admin.referral._shell_start')
<div class="alert alert-warning">Нужно обновить базу данных (миграция referral program).</div>
@include('admin.referral._shell_end')
@endsection
