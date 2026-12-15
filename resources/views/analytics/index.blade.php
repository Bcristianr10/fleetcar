@extends('layouts.home')

@php
    $tabs = ['stock' => ['fa-boxes-stacked', __('Current stock')], 'issued' => ['fa-arrow-up-from-bracket', __('Most issued parts')], 'equipment' => ['fa-truck', __('Equipment with most changes')]];
    $top = $rows->take(15);
@endphp

@section('contenido')
    <div class="container-fluid px-3 px-lg-4 py-4">
        @include('partials.page-header', ['title' => __('Rotation'), 'subtitle' => __('How parts move through the workshops.')])

        <ul class="nav nav-underline mb-3">
            @foreach ($tabs as $key => [$icon, $text])
                <li class="nav-item">
                    <a @class(['nav-link portal-icon-btn d-flex align-items-center gap-2', 'active' => $tab === $key]) href="{{ route('analytics.index', ['tab' => $key] + request()->only(['rotation', 'category', 'from', 'to'])) }}"><i class="fa-solid {{ $icon }}"></i>{{ $text }}</a>
                </li>
            @endforeach
        </ul>

        <form method="get" class="row g-2 mb-3">
            <input type="hidden" name="tab" value="{{ $tab }}">
            @if (request('category'))
                <input type="hidden" name="category" value="{{ request('category') }}">
            @endif
            <div class="col-12 col-md-4 col-lg-3">
                <label class="form-label" for="rotation">@lang('Parts')</label>
                <select class="form-select" id="rotation" name="rotation" data-autosubmit>
                    <option value="high" @selected($highOnly)>@lang('High rotation only')</option>
                    <option value="all" @selected(! $highOnly)>@lang('All')</option>
                </select>
            </div>
            @if ($tab === 'stock')
                <div class="col-12 col-md-4 col-lg-3">
                    <label class="form-label" for="workshop_id">@lang('Workshop')</label>
                    <select class="form-select" id="workshop_id" name="workshop_id" data-autosubmit>
                        <option value="">@lang('All')</option>
                        @foreach ($workshops as $id => $name)
                            <option value="{{ $id }}" @selected(request('workshop_id') == $id)>{{ $name }}</option>
                        @endforeach
                    </select>
                </div>
            @else
                @foreach (['from' => [__('From'), $from], 'to' => [__('To'), $to]] as $name => [$label, $date])
                    <div class="col-6 col-md-4 col-lg-3">
                        <label class="form-label" for="{{ $name }}">{{ $label }}</label>
                        <input type="date" class="form-control" id="{{ $name }}" name="{{ $name }}" value="{{ $date->toDateString() }}" data-autosubmit>
                    </div>
                @endforeach
            @endif
        </form>

        @if ($tab !== 'stock')
            @include('partials.category-filter')
        @endif

        @if ($rows->isEmpty())
            @include('partials.empty')
            @if ($highOnly)
                <p class="small text-body-secondary text-center">@lang('Mark parts as high rotation in the item catalog.')</p>
            @endif
        @else
            <div class="row g-3">
                <div class="col-12 col-xl-7">
                    <div class="card bg-surface border rounded-4">
                        <div class="card-body">
                            <h2 class="h6 fw-semibold">{{ $tabs[$tab][1] }}</h2>
                            <div data-chart="{{ json_encode(['type' => 'bar', 'height' => max(120, $top->count() * 40 + 20), 'name' => $tabs[$tab][1], 'unit' => '', 'labels' => $top->map(fn ($row) => \Illuminate\Support\Str::limit($row['label'], 18)), 'series' => $top->pluck('value'), 'colors' => ['--bs-primary']]) }}"></div>
                        </div>
                    </div>
                </div>
                <div class="col-12 col-xl-5">
                    <div class="card bg-surface border rounded-4">
                        <div class="card-body table-responsive p-3">
                            <table class="table table-hover align-middle w-100" data-datatable>
                                <thead>
                                    <tr>
                                        <th>{{ $tab === 'equipment' ? __('Vehicle') : __('Item') }}</th>
                                        <th class="text-end">{{ ['stock' => __('Available'), 'issued' => __('Quantity'), 'equipment' => __('Changes')][$tab] }}</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    @foreach ($rows as $row)
                                        <tr>
                                            <td>{{ $row['label'] }}</td>
                                            <td class="text-end text-nowrap" data-order="{{ $row['value'] }}">{{ $row['value'] }} {{ $row['unit'] }}</td>
                                        </tr>
                                    @endforeach
                                </tbody>
                            </table>
                        </div>
                    </div>
                </div>
            </div>
        @endif
    </div>
@endsection
