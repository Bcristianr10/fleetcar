@extends(request()->hasHeader('X-Modal') ? 'layouts.modal' : 'layouts.home')

@section('contenido')
    @php($local = fn ($date) => $date?->timezone('America/Bogota')->format('d/m/Y H:i') ?? '—')
    <div class="container-fluid px-3 px-lg-4 pb-4 {{ request()->hasHeader('X-Modal') ? '' : 'pt-4' }}">
        @include('partials.page-header', ['title' => __('Vehicle history'), 'backUrl' => route('vehicles.index'), 'subtitle' => $vehicle->plate.' · '.$vehicle->company->name])

        <div class="card bg-surface border rounded-4 mb-3">
            <dl class="card-body row g-3 mb-0">
                @foreach ([__('Current km') => number_format($vehicle->current_km), __('Average km per day') => $vehicle->average_daily_km ?? '—',
                    __('Warranty until (date)') => $vehicle->warranty_until_date?->format('d/m/Y') ?? '—', __('Warranty until (km)') => $vehicle->warranty_until_km !== null ? number_format($vehicle->warranty_until_km) : '—'] as $label => $value)
                    <div class="col-6 col-md-3">
                        <dt class="small text-body-secondary fw-normal">{{ $label }}</dt>
                        <dd class="fw-medium mb-0">{{ $value }}</dd>
                    </div>
                @endforeach
            </dl>
        </div>

        <h2 class="h6 fw-semibold">@lang('Services')</h2>
        @if ($serviceRequests->isEmpty())
            @include('partials.empty')
        @else
            <ul class="list-group mb-3">
                @foreach ($serviceRequests as $serviceRequest)
                    @php($order = $serviceRequest->serviceOrder)
                    <li class="list-group-item bg-surface">
                        <a class="d-flex flex-wrap justify-content-between gap-2 portal-icon-btn text-decoration-none text-body" href="{{ $order ? route('service-orders.show', $order) : route('service-orders.warranty', $serviceRequest) }}">
                            <span class="fw-medium"><i class="fa-solid {{ $order ? 'fa-screwdriver-wrench' : 'fa-shield-halved' }} me-1"></i>{{ $local($serviceRequest->date) }} · {{ $serviceRequest->type->label() }}</span>
                            <span class="badge rounded-pill bg-primary-subtle text-primary-emphasis align-self-center">{{ $order ? $order->status->label() : __('Warranty') }}</span>
                        </a>
                        <div class="small text-body-secondary">
                            {{ number_format($serviceRequest->mileage) }} km · {{ $serviceRequest->mechanic->name }} · {{ \App\Models\SystemSetting::money($order ? $order->total_cost : $serviceRequest->externalService?->cost) }}
                        </div>
                        <div class="small">{{ $order ? $order->labors->pluck('jobType.name')->implode(', ') : $serviceRequest->externalService?->agency }}</div>
                    </li>
                @endforeach
            </ul>
        @endif

        @if ($partAlerts->isNotEmpty())
            <h2 class="h6 fw-semibold">@lang('Installed parts')</h2>
            <ul class="list-group mb-3">
                @foreach ($partAlerts as $partAlert)
                    <li class="list-group-item bg-surface d-flex justify-content-between gap-2">
                        <span>
                            {{ $partAlert->materialIssueLine->batch->purchaseOrderLine->item->name }} {{ $partAlert->materialIssueLine->position ? __($partAlert->materialIssueLine->position) : '' }}
                            <span class="d-block small text-body-secondary">{{ $partAlert->installed_on->format('d/m/Y') }} · {{ number_format($partAlert->base_km) }} km @if ($partAlert->target_km) → {{ number_format($partAlert->target_km) }} km @endif</span>
                        </span>
                        <span class="badge bg-body-secondary text-body-secondary align-self-start">{{ $partAlert->alert->status->label() }}</span>
                    </li>
                @endforeach
            </ul>
        @endif

        @if ($readings->isNotEmpty())
            <h2 class="h6 fw-semibold">@lang('Mileage')</h2>
            <ul class="list-group mb-3">
                @foreach ($readings as $reading)
                    <li class="list-group-item bg-surface d-flex justify-content-between gap-2">
                        <span>{{ number_format($reading->km) }} km <span class="d-block small text-body-secondary">{{ $local($reading->date) }} · {{ $reading->user->name }}</span></span>
                        <span class="badge bg-body-secondary text-body-secondary align-self-start">{{ $reading->status->label() }}</span>
                    </li>
                @endforeach
            </ul>
        @endif
    </div>
@endsection
