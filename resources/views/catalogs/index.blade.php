@extends('layouts.home')

@section('contenido')
    <div class="container-fluid px-3 px-lg-4 py-4">
        @include('partials.page-header', ['title' => $section->label()] + ($canManage ? ['actionUrl' => route("{$section->value}.create"), 'actionLabel' => __('New')] : []))

        @if ($canManage && in_array($section, [\App\Enums\PortalSectionEnum::Vehicles, \App\Enums\PortalSectionEnum::Items], true))
            <a href="{{ route("{$section->value}.import") }}" data-modal class="btn btn-outline-primary portal-icon-btn mb-3 d-inline-flex align-items-center gap-2">
                <i class="fa-solid fa-file-csv"></i>@lang('Import')
            </a>
        @endif

        @if ($section === \App\Enums\PortalSectionEnum::Vehicles)
            @include('partials.category-filter')
        @endif

        @if ($records->isEmpty())
            @include('partials.empty')
        @else
            <div class="card bg-surface border rounded-4">
                <div class="card-body table-responsive p-3">
                    <table class="table table-hover align-middle w-100" data-datatable>
                        <thead>
                            <tr>
                            <th>{{ $section === \App\Enums\PortalSectionEnum::Vehicles ? __('Plate') : __('Name') }}</th>
                            <th>@lang('Detail')</th>
                            <th class="text-end no-sort">@lang('Actions')</th>
                            </tr>
                        </thead>
                        <tbody>
                            @foreach ($records as $record)
                                <tr>
                                    <td>
                                        @if ($section === \App\Enums\PortalSectionEnum::Vehicles)
                                            <div class="d-flex align-items-center gap-3"><x-fleet-icon :vehicle="$record"/><span class="fw-semibold">{{ $record->plate }}</span></div>
                                        @else
                                            {{ $record->name ?? $record->plate }}
                                        @endif
                                    </td>
                                    <td>@if ($section === \App\Enums\PortalSectionEnum::Items)
                                            {{ $record->type->label() }}@if ($record->code) · <span class="font-monospace">{{ $record->code }}</span>@endif
                                        @elseif ($section === \App\Enums\PortalSectionEnum::Vehicles)
                                            @if ($record->unit_code) <span class="fw-semibold">{{ $record->unit_code }}</span> · @endif
                                            {{ $record->category?->label() ?? __('Uncategorized') }} · {{ $record->formatMeter() }}
                                            @if ($record->engineType) · {{ $record->engineType->name }} @endif
                                            @if ($record->ownership === \App\Enums\OwnershipEnum::External)
                                                <span class="badge rounded-pill bg-info-subtle text-info-emphasis"><i class="fa-solid fa-handshake me-1"></i>{{ $record->ownership->label() }}</span>
                                            @endif
                                            @if ($record->mountedOn) · <i class="fa-solid fa-link me-1"></i>{{ $record->mountedOn->plate }} @endif
                                            @if ($record->mountedUnit) · <i class="fa-solid fa-link me-1"></i>{{ $record->mountedUnit->plate }} @endif
                                            @if ($record->model) · {{ $record->model }} @endif
                                            @if ($record->vin) · {{ __('VIN') }} {{ $record->vin }} @endif
                                            <span class="badge rounded-pill {{ $record->operational_status === \App\Enums\OperationalStatusEnum::Operative ? 'bg-success-subtle text-success-emphasis' : 'bg-danger-subtle text-danger-emphasis' }}">
                                                <i class="fa-solid {{ $record->operational_status === \App\Enums\OperationalStatusEnum::Operative ? 'fa-check' : 'fa-ban' }} me-1"></i>{{ $record->operational_status->label() }}
                                            </span>
                                            @if ($record->isUnderWarranty($record->current_km, now()))
                                                <span class="badge rounded-pill bg-info-subtle text-info-emphasis"><i class="fa-solid fa-shield-halved me-1"></i>@lang('Warranty')</span>
                                            @endif
                                            @if ($onLoan->has($record->id))
                                                <span class="badge rounded-pill bg-secondary-subtle text-secondary-emphasis"><i class="fa-solid fa-people-carry-box me-1"></i>@lang('On loan')</span>
                                            @endif
                                            @if ($openOrders->has($record->id))
                                                <span class="badge rounded-pill bg-warning-subtle text-warning-emphasis"><i class="fa-solid fa-screwdriver-wrench me-1"></i>@lang('Open order')</span>
                                            @endif
                                        @elseif ($section === \App\Enums\PortalSectionEnum::ItemCategories)
                                            {{ $record->margin_percent === null ? __('Global value') : (float) $record->margin_percent.'%' }}@unless ($record->active) · @lang('Inactive')@endunless
                                        @elseif ($section === \App\Enums\PortalSectionEnum::JobTypes)
                                            {{ $record->jobCategory->name }} · {{ \App\Models\SystemSetting::money($record->flat_rate) }}
                                        @else
                                            <span class="badge rounded-pill {{ $record->active ? 'bg-success-subtle text-success-emphasis' : 'bg-secondary-subtle text-secondary-emphasis' }}">
                                                <i class="fa-solid {{ $record->active ? 'fa-check' : 'fa-ban' }} me-1"></i>{{ $record->active ? __('Active') : __('Inactive') }}
                                            </span>
                                        @endif</td>
                                    <td class="text-end">
                                        @if ($section === \App\Enums\PortalSectionEnum::Vehicles)
                                            <a href="{{ route('vehicles.history', $record->id) }}" data-modal class="btn btn-sm portal-action portal-action-primary" aria-label="@lang('Vehicle history')" title="@lang('Vehicle history')">
                                                <i class="fa-solid fa-clock-rotate-left"></i>
                                            </a>
                                        @endif
                                        @if (in_array($section, [\App\Enums\PortalSectionEnum::Vehicles, \App\Enums\PortalSectionEnum::Items], true))
                                            <a href="{{ route('scan.label', [$section === \App\Enums\PortalSectionEnum::Vehicles ? 'vehicle' : 'item', $record->id]) }}" class="btn btn-sm portal-action portal-action-primary" aria-label="@lang('QR and barcode label')" title="@lang('QR and barcode label')">
                                                <i class="fa-solid fa-qrcode"></i>
                                            </a>
                                        @endif
                                        <div @class(['d-inline-flex gap-1', 'd-none' => ! $canManage])>
                                            <a href="{{ route("{$section->value}.edit", $record->id) }}" data-modal class="btn btn-sm portal-action portal-action-primary" aria-label="@lang('Edit')" title="@lang('Edit')">
                                                <i class="fa-solid fa-pen"></i>
                                            </a>
                                            <form method="post" action="{{ route("{$section->value}.destroy", $record->id) }}"
                                                data-confirm="{{ __('Delete ":name"? This cannot be undone.', ['name' => $record->name]) }}" data-confirm-button="@lang('Delete')">
                                                @csrf
                                                @method('delete')
                                                <button type="submit" class="btn btn-sm portal-action portal-action-danger" aria-label="@lang('Delete')" title="@lang('Delete')">
                                                    <i class="fa-solid fa-trash"></i>
                                                </button>
                                            </form>
                                        </div>
                                    </td>
                                </tr>
                            @endforeach
                        </tbody>
                    </table>
                </div>
            </div>
        @endif
    </div>
@endsection
