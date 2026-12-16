@extends('layouts.home')

@section('contenido')
    <div class="container-fluid px-3 px-lg-4 py-4">
        @include('partials.page-header', ['title' => __('Service orders')] + (auth()->user()->can(\App\Enums\PermissionsEnum::RegisterPastServices->value)
            ? ['actionUrl' => route('service-orders.past.create'), 'actionLabel' => __('Register past service'), 'actionIcon' => 'fa-clock-rotate-left', 'actionOutline' => true] : []))
        @include('partials.since-filter')
        @include('partials.category-filter')

        @if ($costs)
            <div class="row g-2 mb-3">
                @foreach ($costs as $label => $value)
                    <div class="col-6 col-lg-3">
                        <div class="card bg-surface border rounded-4 h-100">
                            <div class="card-body p-3">
                                <div class="small text-body-secondary">{{ $label }}</div>
                                <div class="fw-semibold">{{ \App\Models\SystemSetting::money($value) }}</div>
                            </div>
                        </div>
                    </div>
                @endforeach
            </div>
        @endif

        @if ($serviceRequests->isEmpty())
            @include('partials.empty')
        @else
            <div class="card bg-surface border rounded-4">
                <div class="card-body table-responsive p-3">
                    <table class="table table-hover align-middle w-100" data-datatable>
                        <thead>
                            <tr>
                                <th>@lang('Vehicle')</th>
                                <th>@lang('Status')</th>
                                <th class="d-none d-md-table-cell">@lang('Type')</th>
                                <th class="d-none d-md-table-cell">@lang('Mechanics')</th>
                                <th class="d-none d-md-table-cell">@lang('Date')</th>
                                <th class="d-none d-lg-table-cell">@lang('Minutes (net / estimated)')</th>
                                <th class="text-end d-none d-md-table-cell">@lang('Cost')</th>
                            </tr>
                        </thead>
                        <tbody>
                            @foreach ($serviceRequests as $serviceRequest)
                                @php($order = $serviceRequest->serviceOrder)
                                <tr>
                                    <td class="fw-medium">
                                        @if ($order)
                                            <a class="d-inline-flex align-items-center gap-2 portal-icon-btn text-decoration-none" href="{{ route('service-orders.show', $order) }}">
                                                <x-fleet-icon size="sm" :vehicle="$serviceRequest->vehicle"/>{{ $serviceRequest->vehicle->plate }}
                                            </a>
                                        @else
                                            <a class="d-inline-flex align-items-center gap-2 portal-icon-btn text-decoration-none" href="{{ route('service-orders.warranty', $serviceRequest) }}">
                                                <x-fleet-icon size="sm" :vehicle="$serviceRequest->vehicle"/>{{ $serviceRequest->vehicle->plate }}
                                            </a>
                                        @endif
                                    </td>
                                    <td>
                                        <span class="badge rounded-pill bg-primary-subtle text-primary-emphasis">
                                            <i class="fa-solid {{ $order ? 'fa-screwdriver-wrench' : 'fa-shield-halved' }} me-1"></i>
                                            {{ $order ? ($order->finished_at && $order->status === \App\Enums\ServiceOrderStatusEnum::InProgress ? __('Finished') : $order->status->label()) : __('Warranty') }}
                                        </span>
                                        @if ($serviceRequest->is_retroactive)
                                            <span class="badge rounded-pill bg-secondary-subtle text-secondary-emphasis"><i class="fa-solid fa-clock-rotate-left me-1"></i>@lang('Historical')</span>
                                        @endif
                                    </td>
                                    <td class="d-none d-md-table-cell">{{ $serviceRequest->type->label() }}</td>
                                    <td class="d-none d-md-table-cell">{{ $serviceRequest->mechanic->name }}</td>
                                    <td class="d-none d-md-table-cell" data-order="{{ $serviceRequest->date->timestamp }}">{{ $serviceRequest->date->timezone('America/Bogota')->format('d/m/Y H:i') }}</td>
                                    <td class="d-none d-lg-table-cell">{{ $order ? ($order->net_minutes ?? '—').' / '.($order->estimated_minutes ?? '—') : $serviceRequest->externalService?->agency }}</td>
                                    <td class="text-end d-none d-md-table-cell">{{ \App\Models\SystemSetting::money($order?->total_cost ?? $serviceRequest->externalService?->cost) }}</td>
                                </tr>
                            @endforeach
                        </tbody>
                    </table>
                </div>
            </div>
        @endif
    </div>
@endsection
