@extends('layouts.home')

@php
    $locale = app()->getLocale();
    $overdue = $entries->where('overdue', true);
    $upcoming = $entries->where('overdue', false);
    $monthUrl = fn ($target) => route('maintenance.index', array_filter(['month' => $target->format('Y-m'), 'category' => request('category')]));
    $stats = [
        [__('Completed'), $completed->count(), 'fa-circle-check', 'success'],
        [__('Upcoming work'), $upcoming->count(), 'fa-calendar-day', 'primary'],
        [__('Early warning'), $statuses->where('state', 'WARNING')->count(), 'fa-bell', 'warning'],
        [__('Overdue'), $overdue->count(), 'fa-triangle-exclamation', 'danger'],
        [__('Without a projected date'), $undated->count(), 'fa-circle-question', 'warning'],
    ];
@endphp

@section('contenido')
    <div class="container-fluid px-3 px-lg-4 py-4">
        @include('partials.page-header', ['title' => __('Maintenance calendar'), 'subtitle' => __('Preventive maintenance projected by month.')])
        @include('maintenance.tabs')

        <div class="row g-2 align-items-end justify-content-between">
            <div class="col-12 col-md-auto mb-3">
                <div class="d-flex align-items-center justify-content-between gap-2 bg-surface border rounded-pill p-1">
                    <a class="btn border-0 rounded-circle portal-icon-btn" href="{{ $monthUrl($month->subMonth()) }}" aria-label="@lang('Previous month')" title="@lang('Previous month')"><i class="fa-solid fa-chevron-left"></i></a>
                    <h2 class="h6 fw-semibold mb-0 text-capitalize text-center px-3">{{ $month->locale($locale)->translatedFormat('F Y') }}</h2>
                    <a class="btn border-0 rounded-circle portal-icon-btn" href="{{ $monthUrl($month->addMonth()) }}" aria-label="@lang('Next month')" title="@lang('Next month')"><i class="fa-solid fa-chevron-right"></i></a>
                </div>
            </div>
            <div class="col-12 col-md">
                <div class="d-flex justify-content-md-end">
                    <div class="flex-grow-1">@include('partials.category-filter')</div>
                </div>
            </div>
        </div>

        @include('maintenance.stats')

        <ul class="nav nav-pills gap-2 mb-3" role="tablist">
            @foreach (['scheduled' => [__('Upcoming work'), $entries->count()], 'completed' => [__('Completed'), $completed->count()]] as $pane => [$text, $total])
                <li class="nav-item" role="presentation">
                    <button type="button" @class(['nav-link rounded-pill portal-icon-btn px-3', 'active' => $loop->first]) id="{{ $pane }}-tab" data-bs-toggle="tab" data-bs-target="#{{ $pane }}" role="tab" aria-controls="{{ $pane }}" aria-selected="{{ $loop->first ? 'true' : 'false' }}">
                        {{ $text }} <span class="badge rounded-pill bg-body-secondary text-body ms-1">{{ $total }}</span>
                    </button>
                </li>
            @endforeach
        </ul>

        <div class="tab-content">
            <div class="tab-pane fade show active" id="scheduled" role="tabpanel" aria-labelledby="scheduled-tab" tabindex="0">
                @if ($entries->isEmpty())
                    @include('partials.empty')
                @else
                    <div class="card bg-surface border rounded-4 overflow-hidden">
                        <ul class="list-group list-group-flush">
                            @foreach ($entries->sortBy(fn (array $entry) => [! $entry['overdue'], $entry['date']->timestamp])->groupBy(fn (array $entry) => $entry['overdue'] ? 'overdue' : $entry['date']->toDateString()) as $day => $rows)
                                @php $late = $day === 'overdue'; @endphp
                                <li class="list-group-item bg-transparent d-flex gap-3 p-3">
                                    <span @class(['portal-date rounded-3 flex-column lh-1', 'bg-danger-subtle text-danger-emphasis' => $late, 'bg-primary-subtle text-primary-emphasis' => ! $late])>
                                        @if ($late)
                                            <i class="fa-solid fa-triangle-exclamation"></i>
                                        @else
                                            <span class="h5 fw-semibold mb-1">{{ $rows->first()['date']->format('d') }}</span>
                                            <span class="small text-uppercase">{{ $rows->first()['date']->locale($locale)->translatedFormat('D') }}</span>
                                        @endif
                                    </span>
                                    <div class="flex-grow-1 min-w-0">
                                        @if ($late)
                                            <div class="small fw-semibold text-danger text-uppercase mb-1">@lang('Overdue')</div>
                                        @endif
                                        <div class="row g-2">
                                            @foreach ($rows as $entry)
                                                @php
                                                    $status = $statuses[$entry['plan']->id] ?? null;
                                                    // El aviso aplica al próximo servicio de cada plan, no a las repeticiones proyectadas.
                                                    $early = $status && $status['state'] === 'WARNING' && ($entry['overdue'] || $entry['date']->isSameDay($entry['plan']->next_due_on));
                                                @endphp
                                                <div class="col-12 col-md-6 col-xl-4">
                                                    <div @class(['border rounded-3 p-2 h-100', 'border-warning bg-warning-subtle' => $early])>
                                                        <div class="d-flex justify-content-between align-items-start gap-2">
                                                            <span class="d-flex align-items-center gap-2 fw-semibold text-break"><x-fleet-icon size="sm" :vehicle="$entry['plan']->vehicle"/>{{ $entry['plan']->vehicle->plate }}</span>
                                                            <span class="badge rounded-pill bg-secondary-subtle text-secondary-emphasis">{{ $entry['plan']->vehicle->category?->label() ?? __('Uncategorized') }}</span>
                                                        </div>
                                                        <div class="small text-body-secondary"><i class="fa-solid fa-wrench me-1"></i>{{ $entry['plan']->jobType->name }}@if ($late) · {{ $entry['date']->format('d/m/Y') }}@endif</div>
                                                        @if ($status && $status['trigger'] && ($early || $status['state'] === 'OVERDUE') && ($entry['overdue'] || $early))
                                                            <div @class(['small fw-semibold mt-1', 'text-warning-emphasis' => $early, 'text-danger' => ! $early])><i class="fa-solid {{ $early ? 'fa-bell' : 'fa-triangle-exclamation' }} me-1"></i>{{ app(\App\Actions\MaintenanceSchedule::class)->remainingText($status) }}</div>
                                                        @endif
                                                    </div>
                                                </div>
                                            @endforeach
                                        </div>
                                    </div>
                                </li>
                            @endforeach
                        </ul>
                    </div>
                @endif

                @if ($undated->isNotEmpty())
                    <div class="card bg-surface border rounded-4 mt-3">
                        <div class="card-body p-3">
                            <h3 class="h6 fw-semibold mb-1"><i class="fa-solid fa-circle-question text-warning me-1"></i>@lang('Without a projected date')</h3>
                            <p class="small text-body-secondary">{{ \App\Actions\MaintenanceSchedule::usesMeter() ? __('These plans depend on usage and the equipment has no daily average yet.') : __('These plans only have a usage interval, and the calculation by usage is turned off.') }}</p>
                            <div class="d-flex flex-wrap gap-2">
                                @foreach ($undated as $plan)
                                    <span class="badge rounded-pill bg-warning-subtle text-warning-emphasis fw-normal">{{ $plan->vehicle->plate }} · {{ $plan->jobType->name }}</span>
                                @endforeach
                            </div>
                        </div>
                    </div>
                @endif
            </div>

            <div class="tab-pane fade" id="completed" role="tabpanel" aria-labelledby="completed-tab" tabindex="0">
                @if ($completed->isEmpty())
                    @include('partials.empty')
                @else
                    <div class="card bg-surface border rounded-4">
                        <div class="card-body table-responsive p-3">
                            <table class="table table-hover align-middle w-100" data-datatable>
                                <thead>
                                    <tr>
                                        <th>@lang('Date')</th>
                                        <th>@lang('Vehicle')</th>
                                        <th>@lang('Job')</th>
                                        <th class="d-none d-lg-table-cell">@lang('Workshop')</th>
                                        <th class="d-none d-md-table-cell text-end">@lang('Mileage')</th>
                                        <th class="text-end no-sort">@lang('Actions')</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    @foreach ($completed as $order)
                                        @php $vehicle = $order->serviceRequest->vehicle; @endphp
                                        <tr>
                                            <td data-order="{{ $order->finished_at->timestamp }}" class="text-nowrap">{{ $order->finished_at->format('d/m/Y') }}</td>
                                            <td>
                                                <div class="d-flex align-items-center gap-2">
                                                    <x-fleet-icon size="sm" :vehicle="$vehicle"/>
                                                    <div>
                                                        <span class="fw-semibold">{{ $vehicle->plate }}</span>
                                                        <div class="small text-body-secondary">{{ $vehicle->category?->label() }}</div>
                                                    </div>
                                                </div>
                                            </td>
                                            <td>{{ $order->labors->map(fn ($labor) => $labor->jobType->name)->implode(', ') }}</td>
                                            <td class="d-none d-lg-table-cell">{{ $order->workshop?->name ?? '—' }}</td>
                                            <td class="d-none d-md-table-cell text-end text-nowrap" data-order="{{ $order->serviceRequest->mileage }}">{{ $order->serviceRequest->mileage > 0 ? $vehicle->formatMeter($order->serviceRequest->mileage) : '—' }}</td>
                                            <td class="text-end"><a href="{{ route('maintenance.orders.show', $order) }}" data-modal class="btn btn-sm portal-action portal-action-primary" aria-label="@lang('View order')" title="@lang('View order')"><i class="fa-solid fa-eye"></i></a></td>
                                        </tr>
                                    @endforeach
                                </tbody>
                            </table>
                        </div>
                    </div>
                @endif
            </div>
        </div>
    </div>
@endsection
