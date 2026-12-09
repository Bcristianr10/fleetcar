<!DOCTYPE html>
<html lang="{{ app()->getLocale() }}">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>{{ __('Order #:id', ['id' => $order->id]) }} · {{ $order->serviceRequest->vehicle->plate }}</title>
    @vite(['resources/scss/app.scss', 'resources/js/app.js'])
    <style>
        .report { max-width: 50rem; }
        .report img { max-height: 16rem; object-fit: contain; }
        .report figure, .report tr { break-inside: avoid; }
    </style>
</head>
<body class="bg-white text-dark" data-bs-theme="light">
    @php($local = fn ($date) => $date?->timezone('America/Bogota')->format('d/m/Y H:i') ?? '—')
    <div class="container report py-3">
        <div class="d-flex justify-content-between gap-2 mb-3 d-print-none">
            <a class="btn btn-sm text-body border rounded-circle d-inline-flex align-items-center justify-content-center" style="width: 2.25rem; height: 2.25rem; padding: 0;" href="{{ route('service-orders.show', $order) }}" aria-label="@lang('Back')" title="@lang('Back')"><i class="fa-solid fa-arrow-left fa-sm"></i></a>
            <button type="button" class="btn btn-primary portal-icon-btn" onclick="window.print()"><i class="fa-solid fa-print me-1"></i>@lang('Print or save as PDF')</button>
        </div>

        <h1 class="h4 mb-0">{{ config('app.name') }} · {{ __('Order #:id', ['id' => $order->id]) }}</h1>
        <p class="mb-3">{{ $order->company->name }} · {{ $order->workshop->name }} · {{ $order->status->label() }}</p>

        <table class="table table-sm">
            <tbody>
                @foreach ([__('Vehicle') => $order->serviceRequest->vehicle->plate, __('Mileage') => number_format($order->serviceRequest->mileage).' km', __('Type') => $order->serviceRequest->type->label(),
                    __('Mechanics') => $order->serviceRequest->mechanic->name, __('Start') => $local($order->started_at), __('Finish') => $local($order->finished_at)] as $label => $value)
                    <tr><th class="fw-normal text-secondary">{{ $label }}</th><td>{{ $value }}</td></tr>
                @endforeach
            </tbody>
        </table>

        <h2 class="h6 fw-semibold">@lang('Labor')</h2>
        <ul>
            @foreach ($order->labors as $labor)
                <li>{{ $labor->jobType->name }}</li>
            @endforeach
        </ul>

        @if ($order->materialIssues->isNotEmpty())
            <h2 class="h6 fw-semibold">@lang('Materials')</h2>
            <ul>
                @foreach ($order->materialIssues->flatMap->materialIssueLines as $line)
                    @php($used = (float) $line->quantity - (float) $line->materialReturnLines->sum('quantity'))
                    @if ($used > 0)
                        <li>{{ $line->batch->purchaseOrderLine->item->name }} · {{ $used }} {{ $line->batch->purchaseOrderLine->item->unit }} {{ $line->position ? '· '.__($line->position) : '' }}</li>
                    @endif
                @endforeach
            </ul>
        @endif

        @foreach ($order->serviceOrderChecklists as $checklist)
            <h2 class="h6 fw-semibold">@lang('Checklist') · {{ $checklist->stage->label() }}</h2>
            <table class="table table-sm">
                <tbody>
                    @foreach ($checklist->answers as $answer)
                        <tr><td>{{ $answer->item->description }} <span class="text-secondary">{{ $answer->note }}</span></td><td class="text-end">{{ $answer->result->label() }}</td></tr>
                    @endforeach
                </tbody>
            </table>
        @endforeach

        @if ($order->evidences->isNotEmpty())
            <h2 class="h6 fw-semibold">@lang('Photos')</h2>
            <div class="row g-2 mb-3">
                @foreach ($order->evidences as $evidence)
                    <figure class="col-6 mb-0">
                        <img class="img-fluid border" src="{{ route('service-orders.evidence', $evidence) }}" alt="{{ $evidence->type->label() }}">
                        <figcaption class="small text-secondary">{{ $evidence->type->label() }} · {{ $local($evidence->device_date) }}</figcaption>
                    </figure>
                @endforeach
            </div>
        @endif

        @foreach ($order->signatures as $signature)
            <figure class="mt-3">
                <img class="img-fluid border-bottom" src="{{ route('service-orders.signature', $signature) }}" alt="@lang('Signature')">
                <figcaption class="small">{{ $signature->signer_name }} · {{ $signature->signer_document }} · {{ $local($signature->date) }}</figcaption>
            </figure>
        @endforeach
    </div>
</body>
</html>
