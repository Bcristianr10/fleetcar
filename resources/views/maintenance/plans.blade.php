@extends('layouts.home')

@php
    [$templates, $equipment] = $plans->partition(fn ($plan) => $plan->isTemplate());
    $today = today();
    $soon = $today->copy()->addDays(30);
    // [texto, color, icono] según la próxima fecha.
    $status = fn ($plan) => match (true) {
        ! $plan->active => [$plan->is_excluded ? __('Excluded') : __('Inactive'), 'secondary', 'fa-ban'],
        $plan->next_due_on === null => [__('Without a projected date'), 'warning', 'fa-circle-question'],
        $plan->next_due_on->lt($today) => [__('Overdue'), 'danger', 'fa-triangle-exclamation'],
        $plan->next_due_on->lte($soon) => [__('Due soon'), 'warning', 'fa-clock'],
        default => [__('On schedule'), 'success', 'fa-check'],
    };
    $frequency = fn ($plan) => collect([
        $plan->interval_days ? __(':count days', ['count' => $plan->interval_days]) : null,
        $plan->interval_meter ? number_format($plan->interval_meter).' '.($plan->vehicle?->meter_type ?? $plan->category->defaultMeter())->unit() : null,
        $plan->interval_hours ? number_format($plan->interval_hours).' h' : null,
    ])->filter()->implode(' · ');
    $active = $equipment->where('active', true);
    $stats = [
        [__('Active plans'), $active->count(), 'fa-list-check', 'primary'],
        [__('Overdue'), $active->filter(fn ($plan) => $plan->next_due_on?->lt($today))->count(), 'fa-triangle-exclamation', 'danger'],
        [__('Due soon'), $active->filter(fn ($plan) => $plan->next_due_on?->betweenIncluded($today, $soon))->count(), 'fa-clock', 'warning'],
        [__('Category plans'), $templates->count(), 'fa-layer-group', 'info'],
    ];
    $panes = ['equipment' => [__('By equipment'), $equipment], 'categories' => [__('By category'), $templates]];
@endphp

@section('contenido')
    <div class="container-fluid px-3 px-lg-4 py-4">
        @include('partials.page-header', ['title' => __('Maintenance plans'), 'subtitle' => __('How often each equipment needs preventive work.')] + ($canManage ? ['actionUrl' => route('maintenance.create'), 'actionLabel' => __('New')] : []))
        @include('maintenance.tabs')
        @include('partials.category-filter')
        @include('maintenance.stats')

        <ul class="nav nav-pills gap-2 mb-3" role="tablist">
            @foreach ($panes as $pane => [$text, $rows])
                <li class="nav-item" role="presentation">
                    <button type="button" @class(['nav-link rounded-pill portal-icon-btn px-3', 'active' => $loop->first]) id="{{ $pane }}-tab" data-bs-toggle="tab" data-bs-target="#{{ $pane }}" role="tab" aria-controls="{{ $pane }}" aria-selected="{{ $loop->first ? 'true' : 'false' }}">
                        {{ $text }} <span class="badge rounded-pill bg-body-secondary text-body ms-1">{{ $rows->count() }}</span>
                    </button>
                </li>
            @endforeach
        </ul>

        <div class="tab-content">
            @foreach ($panes as $pane => [$text, $rows])
                @php($byCategory = $pane === 'categories')
                <div @class(['tab-pane fade', 'show active' => $loop->first]) id="{{ $pane }}" role="tabpanel" aria-labelledby="{{ $pane }}-tab" tabindex="0">
                    @if ($rows->isEmpty())
                        @include('partials.empty')
                    @else
                        <div class="card bg-surface border rounded-4">
                            <div class="card-body table-responsive p-3">
                                <table class="table table-hover align-middle w-100" data-datatable>
                                    <thead>
                                        <tr>
                                            <th>{{ $byCategory ? __('Category') : __('Vehicle') }}</th>
                                            <th>@lang('Job')</th>
                                            @unless ($byCategory)
                                                <th>@lang('Next date')</th>
                                            @endunless
                                            <th @class(['d-none d-md-table-cell' => ! $byCategory])>@lang('Frequency')</th>
                                            @unless ($byCategory)
                                                <th class="d-none d-lg-table-cell">@lang('Last done on')</th>
                                            @endunless
                                            @if ($canManage)
                                                <th class="text-end no-sort">@lang('Actions')</th>
                                            @endif
                                        </tr>
                                    </thead>
                                    <tbody>
                                        @foreach ($rows as $plan)
                                            @php([$label, $color, $icon] = $status($plan))
                                            <tr>
                                                <td>
                                                    <div class="d-flex align-items-center gap-3">
                                                        <x-fleet-icon :category="$byCategory ? $plan->category : null" :vehicle="$byCategory ? null : $plan->vehicle"/>
                                                        <div>
                                                            <span class="fw-semibold">{{ $byCategory ? $plan->category->label() : $plan->vehicle->plate }}</span>
                                                            @unless ($byCategory)
                                                                <div class="small text-body-secondary">{{ $plan->vehicle->category?->label() ?? __('Uncategorized') }}@if ($plan->template_id) · <i class="fa-solid fa-layer-group me-1"></i>@lang('From category')@endif</div>
                                                            @endunless
                                                        </div>
                                                    </div>
                                                </td>
                                                <td>
                                                    {{ $plan->jobType->name }}
                                                    @if ($byCategory && ! $plan->active)
                                                        <span class="badge rounded-pill bg-secondary-subtle text-secondary-emphasis"><i class="fa-solid fa-ban me-1"></i>@lang('Inactive')</span>
                                                    @endif
                                                </td>
                                                @unless ($byCategory)
                                                    <td data-order="{{ $plan->next_due_on?->timestamp }}">
                                                        <div class="text-nowrap">{{ $plan->next_due_on?->format('d/m/Y') ?? '—' }}</div>
                                                        <span class="badge rounded-pill bg-{{ $color }}-subtle text-{{ $color }}-emphasis"><i class="fa-solid {{ $icon }} me-1"></i>{{ $label }}</span>
                                                    </td>
                                                @endunless
                                                <td @class(['d-none d-md-table-cell' => ! $byCategory])>{{ $frequency($plan) }}</td>
                                                @unless ($byCategory)
                                                    <td class="d-none d-lg-table-cell text-nowrap" data-order="{{ $plan->last_done_on?->timestamp }}">{{ $plan->last_done_on?->format('d/m/Y') ?? '—' }}</td>
                                                @endunless
                                                @if ($canManage)
                                                    <td class="text-end">
                                                        <div class="d-inline-flex gap-1">
                                                            <a href="{{ route('maintenance.edit', $plan) }}" data-modal class="btn btn-sm portal-action portal-action-primary" aria-label="@lang('Edit')" title="@lang('Edit')"><i class="fa-solid fa-pen"></i></a>
                                                            @unless ($plan->template_id)
                                                                <form method="post" action="{{ route('maintenance.destroy', $plan) }}" data-confirm="{{ __('Delete ":name"? This cannot be undone.', ['name' => ($plan->vehicle?->plate ?? $plan->category->label()).' · '.$plan->jobType->name]) }}" data-confirm-button="@lang('Delete')">
                                                                    @csrf
                                                                    @method('delete')
                                                                    <button type="submit" class="btn btn-sm portal-action portal-action-danger" aria-label="@lang('Delete')" title="@lang('Delete')"><i class="fa-solid fa-trash"></i></button>
                                                                </form>
                                                            @endunless
                                                        </div>
                                                    </td>
                                                @endif
                                            </tr>
                                        @endforeach
                                    </tbody>
                                </table>
                            </div>
                        </div>
                    @endif
                </div>
            @endforeach
        </div>
    </div>
@endsection
