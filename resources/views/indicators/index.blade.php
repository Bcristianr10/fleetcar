@extends('layouts.home')

@section('contenido')
    <div class="container-fluid px-3 px-lg-4 py-4">
        @include('partials.page-header', ['title' => __('Dashboard'), 'subtitle' => __('Monthly results, updated every day.')])

        @if ($seesIndicators)
            <ul class="nav nav-underline mb-3">
                @foreach (['overview' => ['fa-gauge-high', __('Overview')], 'indicators' => ['fa-chart-line', __('Detailed indicators')]] as $key => [$icon, $text])
                    <li class="nav-item">
                        <a @class(['nav-link portal-icon-btn d-flex align-items-center gap-2', 'active' => $tab === $key]) href="{{ route('indicators.index', ['tab' => $key] + request()->only(['category', 'month'])) }}"><i class="fa-solid {{ $icon }}"></i>{{ $text }}</a>
                    </li>
                @endforeach
            </ul>
        @endif

        @include('partials.category-filter')

        @if ($tab === 'overview')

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

            @if ($fleet !== null)
                <div class="col-12 col-lg-4">
                    <div class="card bg-surface border rounded-4 h-100">
                        <div class="card-body p-3">
                            <h2 class="h6 fw-semibold">@lang('Fleet status')</h2>
                            @if (array_sum($fleet) > 0)
                                <div role="img" aria-label="{{ collect($fleet)->map(fn ($total, $label) => "{$label}: {$total}")->implode(', ') }}"
                                    data-chart="{{ json_encode(['type' => 'donut', 'height' => 260, 'labels' => array_keys($fleet), 'series' => array_values($fleet), 'totalLabel' => __('Total'), 'colors' => ['--bs-success', '--bs-warning', '--bs-danger']]) }}"></div>
                            @else
                                <p class="text-body-secondary mb-0">@lang('No records found.')</p>
                            @endif
                        </div>
                    </div>
                </div>
            @endif

            @if ($openOrders !== null)
                <div class="col-12 col-lg-4">
                    <div class="card bg-surface border rounded-4 h-100">
                        <div class="card-body p-3">
                            <h2 class="h6 fw-semibold">@lang('Service orders')</h2>
                            @if (array_sum($openOrders) > 0)
                                <div role="img" aria-label="{{ collect($openOrders)->map(fn ($total, $label) => "{$label}: {$total}")->implode(', ') }}"
                                    data-chart="{{ json_encode(['type' => 'donut', 'height' => 260, 'labels' => array_keys($openOrders), 'series' => array_values($openOrders), 'totalLabel' => __('Total'), 'colors' => ['--bs-info', '--bs-primary', '--bs-warning', '--bs-success']]) }}"></div>
                            @else
                                <p class="text-body-secondary mb-0">@lang('No records found.')</p>
                            @endif
                        </div>
                    </div>
                </div>
            @endif

            @if ($mine !== null)
                <div class="col-12 col-lg-4">
                    <div class="card bg-surface border rounded-4 h-100">
                        <div class="card-body p-3">
                            <h2 class="h6 fw-semibold">@lang('My month')</h2>
                            @foreach ($mine['stats'] as $label => $value)
                                <div class="d-flex justify-content-between gap-2 border-bottom py-1 small">
                                    <span class="min-w-0 text-break">{{ $label }}</span>
                                    <strong class="text-nowrap">{{ $value }}</strong>
                                </div>
                            @endforeach
                            <div class="small text-body-secondary mt-3 mb-1">@lang('Pending follow-up')</div>
                            @if (array_sum($mine['followUp']) > 0)
                                <div role="img" aria-label="{{ collect($mine['followUp'])->map(fn ($total, $label) => "{$label}: {$total}")->implode(', ') }}"
                                    data-chart="{{ json_encode(['type' => 'bar', 'height' => 4 * 40 + 20, 'name' => __('Pending follow-up'), 'unit' => '', 'labels' => array_keys($mine['followUp']), 'series' => array_values($mine['followUp']), 'colors' => ['--bs-warning', '--bs-danger', '--bs-warning', '--bs-danger']]) }}"></div>
                            @else
                                <p class="text-body-secondary small mb-0"><i class="fa-solid fa-circle-check text-success me-1"></i>@lang('Nothing pending.')</p>
                            @endif
                            <a href="{{ \App\Enums\PortalSectionEnum::Field->url() }}" class="btn btn-primary portal-icon-btn w-100 mt-3"><i class="fa-solid fa-helmet-safety me-1"></i>{{ \App\Enums\PortalSectionEnum::Field->label() }}</a>
                        </div>
                    </div>
                </div>

                @foreach ($mine['trends'] as $trend)
                    <div class="col-12 col-lg-6">
                        <div class="card bg-surface border rounded-4 h-100">
                            <div class="card-body p-3">
                                <h2 class="h6 fw-semibold">{{ $trend['title'] }} <span class="text-body-secondary fw-normal">· @lang('Last 6 months')@if ($trend['unit']) ({{ $trend['unit'] }})@endif</span></h2>
                                <div role="img" aria-label="{{ collect($trend['labels'])->map(fn ($label, $index) => "{$label}: {$trend['data'][$index]}")->implode(', ') }}"
                                    data-chart="{{ json_encode(['type' => 'area', 'height' => 180, 'labels' => $trend['labels'], 'series' => [['name' => $trend['title'], 'data' => $trend['data']]], 'colors' => [$loop->first ? '--bs-primary' : '--bs-info']]) }}"></div>
                            </div>
                        </div>
                    </div>
                @endforeach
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

        @if ($operations && $operations['cards'])
            <h2 class="h6 fw-semibold">@lang('Operation at a glance')</h2>
            <div class="row g-3 mb-3">
                @foreach ($operations['cards'] as $card)
                    <div class="col-12 col-sm-6 col-xl-4">
                        <a href="{{ $card['url'] }}" class="card bg-surface border rounded-4 h-100 text-decoration-none text-body">
                            <div class="card-body d-flex align-items-center gap-3 p-3">
                                <span class="portal-date rounded-circle bg-{{ $card['color'] }}-subtle text-{{ $card['color'] }}-emphasis"><i class="fa-solid {{ $card['icon'] }}"></i></span>
                                <div class="min-w-0">
                                    <div class="small text-body-secondary text-break">{{ $card['label'] }}</div>
                                    <div class="h4 fw-semibold mb-0 text-break">{{ $card['value'] }}</div>
                                    <div class="small text-body-secondary">{{ $card['hint'] }}</div>
                                </div>
                                <i class="fa-solid fa-chevron-right ms-auto text-body-secondary" aria-hidden="true"></i>
                            </div>
                        </a>
                    </div>
                @endforeach
            </div>

            <h2 class="h6 fw-semibold">@lang('Needs your attention')</h2>
            <div class="row g-3 mb-3">
                @foreach ($operations['lists'] as $list)
                    <div class="col-12 col-lg-6">
                        <div class="card bg-surface border rounded-4 h-100">
                            <div class="card-body p-3">
                                <h3 class="h6 fw-semibold d-flex align-items-center gap-2">
                                    <i class="fa-solid {{ $list['icon'] }} text-body-secondary" aria-hidden="true"></i>
                                    <a href="{{ $list['url'] }}" class="text-body text-decoration-none">{{ $list['title'] }}</a>
                                </h3>
                                @forelse ($list['rows'] as $row)
                                    <a href="{{ $row['url'] }}" class="d-flex justify-content-between gap-2 border-bottom py-2 text-decoration-none text-body small portal-icon-btn">
                                        <span class="min-w-0 text-break fw-medium">{{ $row['title'] }}</span>
                                        <span class="text-body-secondary text-end">{{ $row['detail'] }}</span>
                                    </a>
                                @empty
                                    <p class="text-body-secondary small mb-0"><i class="fa-solid fa-circle-check text-success me-1"></i>@lang('Nothing pending.')</p>
                                @endforelse
                            </div>
                        </div>
                    </div>
                @endforeach
            </div>
        @endif
        @else
        <form method="get" class="row g-2 mb-3">
            <input type="hidden" name="tab" value="indicators">
            @if (request('category'))
                <input type="hidden" name="category" value="{{ request('category') }}">
            @endif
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

                            @forelse ($indicator->indicatorValues->take(5) as $value)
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
                            @if ($indicator->indicatorValues->count() > 5)
                                <p class="small text-body-secondary mt-2 mb-0">{{ __('Showing the top :shown of :total.', ['shown' => 5, 'total' => $indicator->indicatorValues->count()]) }}</p>
                            @endif

                            @php($trend = $trends[$indicator->id])
                            @php($peak = (float) $trend['months']->max())
                            @if ($peak > 0)
                                <div class="small text-body-secondary mt-3">@lang('Last 6 months') · {{ $trend['label'] }}</div>
                                <div role="img" aria-label="{{ $trend['months']->map(fn ($amount, $label) => "{$label}: ".($amount ?? '—'))->implode(', ') }}"
                                    data-chart="{{ json_encode(['type' => 'area', 'height' => 180, 'labels' => $trend['months']->keys()->values(), 'series' => [['name' => $trend['label'], 'data' => $trend['months']->values()]]]) }}"></div>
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
                            @if ($rows->isNotEmpty())
                                <div role="img" aria-label="{{ $rows->map(fn ($value, $label) => "{$label}: {$value} {$unit}")->implode(', ') }}"
                                    data-chart="{{ json_encode(['type' => 'bar', 'height' => max(120, $rows->count() * 40 + 20), 'name' => $title, 'unit' => $unit, 'labels' => $rows->keys()->values(), 'series' => $rows->values()]) }}"></div>
                            @else
                                <p class="text-body-secondary mb-0">@lang('No records found.')</p>
                            @endif
                        </div>
                    </div>
                </div>
            @endforeach
        </div>
        @endif
        @endif
    </div>
@endsection
