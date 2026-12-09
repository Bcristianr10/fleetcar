@extends('layouts.home')

@section('contenido')
    <div class="container-fluid px-3 px-lg-4 py-4">
        @include('partials.page-header', ['title' => __('Dashboard'), 'subtitle' => __('Monthly results, updated every day.')])

        <div class="row g-3 mb-3">
            @if ($decisions->isNotEmpty())
                <div class="col-12 col-lg-4">
                    <div class="card bg-surface border rounded-4 h-100">
                        <div class="card-body p-3">
                            <h2 class="h6 fw-semibold">@lang('Waiting for your decision')</h2>
                            <div class="list-group list-group-flush">
                                @foreach ($decisions as $section)
                                    <a href="{{ $section->url() }}" class="list-group-item list-group-item-action bg-transparent d-flex align-items-center gap-2 px-0 portal-icon-btn">
                                        <i class="fa-solid {{ $section->icon() }} text-body-secondary" aria-hidden="true"></i>
                                        <span class="me-auto">{{ $section->label() }}</span>
                                        <span @class(['badge rounded-pill', 'bg-danger' => $section->pendingCount() > 0, 'bg-secondary-subtle text-secondary-emphasis' => $section->pendingCount() === 0])>{{ $section->pendingCount() }}</span>
                                    </a>
                                @endforeach
                            </div>
                        </div>
                    </div>
                </div>
            @endif

            @if ($openOrders !== null)
                @php($peakOrders = max(1, max($openOrders)))
                <div class="col-12 col-lg-4">
                    <div class="card bg-surface border rounded-4 h-100">
                        <div class="card-body p-3">
                            <h2 class="h6 fw-semibold">@lang('Service orders')</h2>
                            @foreach ($openOrders as $label => $total)
                                <div class="mb-2" role="group" aria-label="{{ $label }}: {{ $total }}">
                                    <div class="d-flex justify-content-between small"><span>{{ $label }}</span><strong>{{ $total }}</strong></div>
                                    <div class="progress" style="height: .5rem" aria-hidden="true"><div class="progress-bar" style="width: {{ round($total / $peakOrders * 100) }}%"></div></div>
                                </div>
                            @endforeach
                        </div>
                    </div>
                </div>
            @endif

            @if ($mine !== null)
                <div class="col-12 col-lg-4">
                    <div class="card bg-surface border rounded-4 h-100">
                        <div class="card-body p-3">
                            <h2 class="h6 fw-semibold">@lang('My month')</h2>
                            @foreach ($mine as $label => $value)
                                <div class="d-flex justify-content-between gap-2 border-bottom py-1 small">
                                    <span class="min-w-0 text-break">{{ $label }}</span>
                                    <strong class="text-nowrap">{{ $value }}</strong>
                                </div>
                            @endforeach
                            <a href="{{ \App\Enums\PortalSectionEnum::Field->url() }}" class="btn btn-primary portal-icon-btn w-100 mt-3"><i class="fa-solid fa-helmet-safety me-1"></i>{{ \App\Enums\PortalSectionEnum::Field->label() }}</a>
                        </div>
                    </div>
                </div>
            @endif

            @if ($expiring !== null)
                <div class="col-12 col-lg-4">
                    <div class="card bg-surface border rounded-4 h-100">
                        <div class="card-body p-3">
                            <h2 class="h6 fw-semibold">@lang('Stock expiring in 30 days')</h2>
                            @forelse ($expiring as $stock)
                                <div class="d-flex justify-content-between gap-2 border-bottom py-1 small">
                                    <span class="min-w-0 text-break">{{ $stock->batch->purchaseOrderLine->item->name }} · {{ $stock->workshop->name }}</span>
                                    <span @class(['text-nowrap', 'text-danger fw-semibold' => $stock->batch->expires_on->isPast()])>{{ $stock->batch->expires_on->format('d/m/Y') }}</span>
                                </div>
                            @empty
                                <p class="text-body-secondary mb-0">@lang('No records found.')</p>
                            @endforelse
                        </div>
                    </div>
                </div>
            @endif
        </div>

        <form method="get" class="row g-2 mb-3">
            <div class="col-12 col-md-4 col-lg-3">
                <label class="form-label" for="month">@lang('Month')</label>
                <input type="month" class="form-control" id="month" name="month" value="{{ $month->format('Y-m') }}" data-autosubmit>
            </div>
        </form>

        @if ($seesIndicators)
        <div class="row g-3">
            @foreach ($indicators as $indicator)
                <div class="col-12 col-lg-6">
                    <div class="card bg-surface border rounded-4 h-100">
                        <div class="card-body p-3">
                            <h2 class="h6 fw-semibold">{{ __($indicator->name) }} <span class="text-body-secondary fw-normal">({{ str_replace('COP', \App\Models\SystemSetting::currencySymbol(), $indicator->unit) }})</span></h2>

                            @forelse ($indicator->indicatorValues as $value)
                                @php($exceeded = $indicator->threshold !== null && $value->value > $indicator->threshold)
                                <div class="d-flex justify-content-between gap-2 border-bottom py-1">
                                    <span class="min-w-0 text-break">{{ $value->vehicle?->plate ?? collect([$value->workshop?->name, $value->company?->name])->filter()->implode(' · ') }}</span>
                                    <span @class(['text-nowrap', 'text-danger fw-semibold' => $exceeded])>
                                        @if ($exceeded)
                                            <i class="fa-solid fa-triangle-exclamation me-1"></i>
                                        @endif
                                        {{ number_format((float) $value->value, 2) }}
                                    </span>
                                </div>
                            @empty
                                <p class="text-body-secondary mb-0">@lang('No records found.')</p>
                            @endforelse

                            @php($trend = $trends[$indicator->id])
                            @php($peak = (float) $trend['months']->max())
                            @if ($peak > 0)
                                <div class="small text-body-secondary mt-3">@lang('Last 6 months') · {{ $trend['label'] }}</div>
                                <div class="d-flex align-items-end gap-1 portal-trend" role="list">
                                    @foreach ($trend['months'] as $label => $amount)
                                        <div class="flex-fill d-flex flex-column justify-content-end h-100 text-center" role="listitem" aria-label="{{ $label }}: {{ $amount ?? '—' }}">
                                            <span class="small text-truncate">{{ $amount === null ? '—' : \Illuminate\Support\Number::abbreviate($amount, maxPrecision: 1) }}</span>
                                            <span class="bg-primary rounded-top" style="height: {{ round(($amount ?? 0) / $peak * 60) }}%"></span>
                                            <span class="small text-body-secondary border-top">{{ $label }}</span>
                                        </div>
                                    @endforeach
                                </div>
                            @endif

                            @if ($canManage)
                                <form method="post" action="{{ route('indicators.update', $indicator) }}" class="input-group mt-3">
                                    @csrf
                                    @method('put')
                                    <span class="input-group-text">@lang('Threshold')</span>
                                    <input type="number" inputmode="decimal" min="0" step="0.01" class="form-control" name="threshold" value="{{ $indicator->threshold }}" aria-label="@lang('Threshold')">
                                    <button type="submit" class="btn btn-outline-primary portal-icon-btn" aria-label="@lang('Save')" title="@lang('Save')"><i class="fa-solid fa-floppy-disk"></i></button>
                                </form>
                            @endif
                        </div>
                    </div>
                </div>
            @endforeach

            @foreach ([[__('Pauses by reason'), $pauses, ''], [__('Net time by job type'), $jobTimes, 'min']] as [$title, $rows, $unit])
                <div class="col-12 col-lg-6">
                    <div class="card bg-surface border rounded-4 h-100">
                        <div class="card-body p-3">
                            <h2 class="h6 fw-semibold">{{ $title }} — @lang('Detail')</h2>
                            @forelse ($rows as $label => $value)
                                <div class="d-flex justify-content-between gap-2 border-bottom py-1">
                                    <span class="min-w-0 text-break">{{ $label }}</span>
                                    <span class="text-nowrap">{{ $value }} {{ $unit }}</span>
                                </div>
                            @empty
                                <p class="text-body-secondary mb-0">@lang('No records found.')</p>
                            @endforelse
                        </div>
                    </div>
                </div>
            @endforeach
        </div>
        @endif
    </div>
@endsection
