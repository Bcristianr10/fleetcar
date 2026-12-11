@extends('layouts.home')

@section('contenido')
    <div class="container-fluid px-3 px-lg-4 py-4">
        @include('partials.page-header', ['title' => __('Maintenance calendar'), 'subtitle' => __('Preventive maintenance projected by month.')])
        @include('maintenance.tabs')
        @include('partials.category-filter')

        <div class="d-flex align-items-center justify-content-between gap-2 mb-3">
            <a class="btn btn-outline-primary portal-icon-btn" href="{{ route('maintenance.index', array_filter(['month' => $month->subMonth()->format('Y-m'), 'category' => request('category')])) }}" aria-label="@lang('Previous month')" title="@lang('Previous month')"><i class="fa-solid fa-chevron-left"></i></a>
            <h2 class="h6 fw-semibold mb-0 text-capitalize text-center">{{ $month->locale(app()->getLocale())->translatedFormat('F Y') }} <span class="badge rounded-pill bg-primary-subtle text-primary-emphasis">{{ $entries->count() }}</span></h2>
            <a class="btn btn-outline-primary portal-icon-btn" href="{{ route('maintenance.index', array_filter(['month' => $month->addMonth()->format('Y-m'), 'category' => request('category')])) }}" aria-label="@lang('Next month')" title="@lang('Next month')"><i class="fa-solid fa-chevron-right"></i></a>
        </div>

        @if ($entries->isEmpty())
            @include('partials.empty')
        @else
            <div class="row g-3">
                @foreach ($entries->groupBy(fn (array $entry) => $entry['overdue'] ? 'overdue' : $entry['date']->toDateString()) as $day => $rows)
                    <div class="col-12 col-md-6 col-xl-4">
                        <div class="card bg-surface border rounded-4 h-100">
                            <div class="card-body p-3">
                                <h3 @class(['h6 fw-semibold text-capitalize', 'text-danger' => $day === 'overdue'])>
                                    <i class="fa-solid {{ $day === 'overdue' ? 'fa-triangle-exclamation' : 'fa-calendar-day' }} me-1"></i>
                                    {{ $day === 'overdue' ? __('Overdue') : $rows->first()['date']->locale(app()->getLocale())->translatedFormat('l j') }}
                                </h3>
                                <ul class="list-group list-group-flush">
                                    @foreach ($rows as $entry)
                                        <li class="list-group-item bg-transparent px-0">
                                            <div class="fw-medium">{{ $entry['plan']->vehicle->plate }} <span class="small text-body-secondary fw-normal">{{ $entry['plan']->vehicle->category?->label() }}</span></div>
                                            <div class="small">{{ $entry['plan']->jobType->name }}@if ($entry['overdue']) · {{ $entry['date']->format('d/m/Y') }}@endif</div>
                                        </li>
                                    @endforeach
                                </ul>
                            </div>
                        </div>
                    </div>
                @endforeach
            </div>
        @endif

        @if ($undated->isNotEmpty())
            <div class="alert alert-warning mt-3 mb-0">
                <strong>@lang('Without a projected date')</strong>
                <div class="small">@lang('These plans depend on usage and the equipment has no daily average yet.')</div>
                <div>{{ $undated->map(fn ($plan) => $plan->vehicle->plate.' · '.$plan->jobType->name)->implode(', ') }}</div>
            </div>
        @endif
    </div>
@endsection
