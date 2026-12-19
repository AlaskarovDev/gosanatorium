@extends('admin.master_layout')
@section('title')
    <title>Экскурсии</title>
@endsection

@section('body-header')
    <h3 class="crancy-header__title m-0">Экскурсии</h3>
    <p class="crancy-header__text">Manage Content >> Экскурсии</p>
@endsection
@section('body-content')
    <section class="crancy-adashboard crancy-show">
        <div class="container container__bscreen">
            <div class="row">
                <div class="col-12">
                    <div class="crancy-body">
                        <div class="crancy-dsinner">
                            <div class="crancy-table crancy-table--v3 mg-top-30">
                                <div class="crancy-customer-filter">
                                    <div class="crancy-customer-filter__single crancy-customer-filter__single--csearch d-flex items-center justify-between create_new_btn_box">
                                        <div class="crancy-header__form crancy-header__form--customer create_new_btn_inline_box">
                                            <h4 class="crancy-product-card__title">Экскурсии ({{ count($excursions) }})</h4>
                                            <div>
                                                <a href="{{ url('/ekskursii') }}" target="_blank" rel="noopener" class="crancy-btn" style="background:#6c757d;color:#fff;"><i class="fa fa-eye"></i> Открыть на сайте</a>
                                                <a href="{{ route('admin.excursions.create') }}" class="crancy-btn"><i class="fa fa-plus"></i> Добавить экскурсию</a>
                                            </div>
                                        </div>
                                    </div>
                                </div>
                                <p class="mg-top-20" style="color:#6c757d;">Порядок в списке = порядок на сайте. Стрелки ▲▼ меняют порядок. На главной показываются первые 3 экскурсии каждой страны.</p>

                                <div class="dataTables_wrapper dt-bootstrap5 no-footer" style="overflow-x:auto;">
                                    @if (count($excursions) > 0)
                                        <table class="crancy-table__main crancy-table__main-v3 no-footer">
                                            <thead class="crancy-table__head">
                                                <tr>
                                                    <th class="crancy-table__column-1 crancy-table__h1">Фото</th>
                                                    <th class="crancy-table__column-2 crancy-table__h2">Название</th>
                                                    <th class="crancy-table__column-2 crancy-table__h2">Страна / город</th>
                                                    <th class="crancy-table__column-2 crancy-table__h2">Цена</th>
                                                    <th class="crancy-table__column-2 crancy-table__h2">На сайте</th>
                                                                                                        <th class="crancy-table__column-3 crancy-table__h3">Порядок / действия</th>
                                                </tr>
                                            </thead>
                                            <tbody class="crancy-table__body">
                                                @foreach ($excursions as $slug => $e)
                                                    <tr>
                                                        <td class="crancy-table__column-1 crancy-table__data-1">
                                                            <img src="{{ \App\Support\Excursions::img($e['image'], true) }}" alt="" style="width:72px;height:54px;object-fit:cover;border-radius:6px;">
                                                        </td>
                                                        <td class="crancy-table__column-2 crancy-table__data-2">
                                                            <h4 class="crancy-table__product-title" style="white-space:normal;max-width:260px;">{{ $e['title'] }}</h4>
                                                            <small style="color:#6c757d;">/ekskursii/{{ $slug }}</small>
                                                        </td>
                                                        <td class="crancy-table__column-2 crancy-table__data-2">
                                                            {{ \App\Support\Excursions::COUNTRIES[$e['country']]['flag'] }} {{ $e['city'] }}
                                                        </td>
                                                        <td class="crancy-table__column-2 crancy-table__data-2">{{ $e['price'] ?? 'По запросу' }}</td>
                                                        <td class="crancy-table__column-2 crancy-table__data-2">
                                                            <form action="{{ route('admin.excursions.toggle', $slug) }}" method="POST" class="d-inline">
                                                                @csrf
                                                                <button type="submit" class="badge border-0 {{ $e['active'] ? 'bg-success' : 'bg-danger' }}" title="Переключить">{{ $e['active'] ? 'Показана' : 'Скрыта' }}</button>
                                                            </form>
                                                        </td>
                                                        <td class="crancy-table__column-3 crancy-table__data-3" style="white-space:nowrap;"><div class="d-flex gap-1 align-items-center">
                                                            @foreach (['up' => '▲', 'down' => '▼'] as $dir => $arrow)
                                                                <form action="{{ route('admin.excursions.move', $slug) }}" method="POST" class="d-inline">
                                                                    @csrf
                                                                    <input type="hidden" name="dir" value="{{ $dir }}">
                                                                    <button type="submit" class="btn btn-sm btn-light" style="min-width:34px;" @disabled(($dir === 'up' && $loop->parent->first) || ($dir === 'down' && $loop->parent->last))>{{ $arrow }}</button>
                                                                </form>
                                                            @endforeach
                                                        
                                                            <a href="{{ route('admin.excursions.edit', $slug) }}" class="crancy-btn" style="background:#0d6efd;color:#fff;" title="Изменить"><i class="fas fa-edit"></i></a>
                                                            <form action="{{ route('admin.excursions.destroy', $slug) }}" method="POST" class="d-inline" onsubmit="return confirm('Удалить экскурсию «{{ addslashes($e['title']) }}»?')">
                                                                @csrf
                                                                @method('DELETE')
                                                                <button type="submit" class="crancy-btn crancy-btn__danger" title="Удалить"><i class="fas fa-trash"></i></button>
                                                            </form>
                                                        </div></td>
                                                    </tr>
                                                @endforeach
                                            </tbody>
                                        </table>
                                    @else
                                        <div class="alert alert-info text-center">Нет экскурсий. Добавьте первую.</div>
                                    @endif
                                </div>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </section>
@endsection
