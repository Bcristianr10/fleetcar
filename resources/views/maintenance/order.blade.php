@extends(request()->hasHeader('X-Modal') ? 'layouts.modal' : 'layouts.home')

@section('contenido')
    @php
        $local = fn ($date) => $date?->timezone('America/Bogota')->format('d/m/Y H:i') ?? '—';
        $request = $order->serviceRequest;
        $parts = $order->historicalPartUsages->map(fn ($usage) => [$usage->item->name, (float) $usage->quantity.' '.$usage->item->unit])
            ->concat($order->materialIssues->flatMap->materialIssueLines->map(fn ($line) => [$line->batch->purchaseOrderLine->item->name, (float) $line->quantity.' '.$line->batch->purchaseOrderLine->item->unit]));
    @endphp
    <div class="container-fluid px-3 px-lg-4 pb-4 {{ request()->hasHeader('X-Modal') ? '' : 'pt-4' }}">
        @include('partials.page-header', ['backUrl' => route('maintenance.index'), 'title' => __('Order #:id', ['id' => $order->id]), 'subtitle' => $request->vehicle->plate.' · '.$order->workshop->name])

        <div class="d-flex flex-wrap gap-2 mb-3">
            <span class="badge rounded-pill bg-success-subtle text-success-emphasis"><i class="fa-solid fa-circle-check me-1"></i>{{ $order->status->label() }}</span>
            <span class="badge rounded-pill bg-secondary-subtle text-secondary-emphasis">{{ $request->type->label() }}</span>
            @if ($request->is_retroactive)
                <span class="badge rounded-pill bg-secondary-subtle text-secondary-emphasis"><i class="fa-solid fa-clock-rotate-left me-1"></i>@lang('Historical')</span>
            @endif
        </div>

        <div class="card bg-surface border rounded-4 mb-3">
            <dl class="card-body row g-3 mb-0">
                @foreach ([__('Vehicle') => $request->vehicle->plate.' · '.($request->vehicle->category?->label() ?? __('Uncategorized')), __('Mechanics') => $request->mechanic->name,
                    __('Start') => $local($order->started_at), __('Finish') => $local($order->finished_at),
                    __('Mileage') => $request->mileage > 0 ? $request->vehicle->formatMeter($request->mileage) : '—'] as $label => $value)
                    <div class="col-12 col-sm-6">
                        <dt class="small text-body-secondary fw-normal">{{ $label }}</dt>
                        <dd class="fw-medium mb-0 text-break">{{ $value }}</dd>
                    </div>
                @endforeach
            </dl>
        </div>

        <div class="card bg-surface border rounded-4 mb-3">
            <div class="card-body">
                <h2 class="h6 fw-semibold">@lang('Job')</h2>
                <div class="d-flex flex-wrap gap-2">
                    @foreach ($order->labors as $labor)
                        <span class="badge rounded-pill bg-primary-subtle text-primary-emphasis fw-normal"><i class="fa-solid fa-wrench me-1"></i>{{ $labor->jobType->name }}</span>
                    @endforeach
                </div>
                @if ($order->notes)
                    <p class="mt-3 mb-0 text-break portal-pre-line">{{ $order->notes }}</p>
                @endif
            </div>
        </div>

        @if ($parts->isNotEmpty())
            <div class="card bg-surface border rounded-4 mb-3">
                <div class="card-body">
                    <h2 class="h6 fw-semibold">@lang('Parts used')</h2>
                    @foreach ($parts as [$name, $quantity])
                        <div class="d-flex justify-content-between gap-2 border-bottom py-1 small">
                            <span class="min-w-0 text-break">{{ $name }}</span>
                            <span class="text-nowrap">{{ $quantity }}</span>
                        </div>
                    @endforeach
                </div>
            </div>
        @endif

        <div class="d-grid d-md-flex justify-content-md-end gap-2">
            <a class="btn btn-link portal-icon-btn" data-modal-close href="{{ route('maintenance.index') }}">@lang('Close')</a>
            @can(\App\Enums\PermissionsEnum::ViewServiceOrders->value)
                <a class="btn btn-outline-primary portal-icon-btn" href="{{ route('service-orders.show', $order) }}" target="_blank" rel="noopener"><i class="fa-solid fa-up-right-from-square me-1"></i>@lang('Open full order')</a>
            @endcan
        </div>
    </div>
@endsection
