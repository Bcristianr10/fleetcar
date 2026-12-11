@extends('layouts.home')

@section('contenido')
    <div class="container-fluid px-3 px-lg-4 py-4">
        @include('partials.page-header', ['title' => __('Maintenance plans'), 'subtitle' => __('How often each equipment needs preventive work.')] + ($canManage ? ['actionUrl' => route('maintenance.create'), 'actionLabel' => __('New')] : []))
        @include('maintenance.tabs')
        @include('partials.category-filter')

        @if ($plans->isEmpty())
            @include('partials.empty')
        @else
            <div class="card bg-surface border rounded-4">
                <div class="card-body table-responsive p-3">
                    <table class="table table-hover align-middle w-100" data-datatable>
                        <thead>
                            <tr>
                                <th>@lang('Vehicle')</th>
                                <th>@lang('Job')</th>
                                <th>@lang('Next date')</th>
                                <th class="d-none d-md-table-cell">@lang('Frequency')</th>
                                <th class="d-none d-lg-table-cell">@lang('Last done on')</th>
                                @if ($canManage)
                                    <th class="text-end no-sort">@lang('Actions')</th>
                                @endif
                            </tr>
                        </thead>
                        <tbody>
                            @foreach ($plans as $plan)
                                <tr>
                                    <td class="fw-medium">
                                        @if ($plan->isTemplate())
                                            {{ $plan->category->label() }} <span class="badge rounded-pill bg-info-subtle text-info-emphasis"><i class="fa-solid fa-layer-group me-1"></i>@lang('Whole category')</span>
                                        @else
                                            {{ $plan->vehicle->plate }}
                                            @if ($plan->template_id)
                                                <span class="badge rounded-pill bg-secondary-subtle text-secondary-emphasis"><i class="fa-solid fa-layer-group me-1"></i>@lang('From category')</span>
                                            @endif
                                        @endif
                                    </td>
                                    <td>{{ $plan->jobType->name }}@unless ($plan->active) <span class="badge rounded-pill bg-secondary-subtle text-secondary-emphasis"><i class="fa-solid fa-ban me-1"></i>{{ $plan->is_excluded ? __('Excluded') : __('Inactive') }}</span>@endunless</td>
                                    <td data-order="{{ $plan->next_due_on?->timestamp }}" @class(['text-danger fw-semibold' => $plan->active && $plan->next_due_on?->lt(today())])>{{ $plan->next_due_on?->format('d/m/Y') ?? '—' }}</td>
                                    <td class="d-none d-md-table-cell">{{ collect([$plan->interval_days ? __(':count days', ['count' => $plan->interval_days]) : null, $plan->interval_meter ? number_format($plan->interval_meter).' '.($plan->vehicle?->meter_type ?? $plan->category->defaultMeter())->unit() : null])->filter()->implode(' · ') }}</td>
                                    <td class="d-none d-lg-table-cell" data-order="{{ $plan->last_done_on?->timestamp }}">{{ $plan->last_done_on?->format('d/m/Y') ?? '—' }}</td>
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
@endsection
