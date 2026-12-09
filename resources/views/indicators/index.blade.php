@extends('layouts.home')

@section('contenido')
    <div class="container-fluid px-3 px-lg-4 py-4">
        @include('partials.page-header', ['title' => __('Indicators'), 'subtitle' => __('Monthly results, updated every day.')])

        <form method="get" class="row g-2 mb-3">
            <div class="col-12 col-md-4 col-lg-3">
                <label class="form-label" for="month">@lang('Month')</label>
                <input type="month" class="form-control" id="month" name="month" value="{{ $month->format('Y-m') }}" data-autosubmit>
            </div>
        </form>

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
    </div>
@endsection
