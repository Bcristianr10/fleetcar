<!DOCTYPE html>
<html lang="{{ app()->getLocale() }}">
<head>
    <meta charset="utf-8">
    <title>{{ __('Order #:id', ['id' => $order->number]) }} · {{ $order->serviceRequest->vehicle->plate }}</title>
    <style>
        @page { margin: 90px 40px 70px 40px; }
        body { font-family: DejaVu Sans, sans-serif; font-size: 10px; color: #1f2937; line-height: 1.45; }
        header { position: fixed; top: -70px; left: 0; right: 0; height: 56px; border-bottom: 2px solid #0d6efd; }
        footer { position: fixed; bottom: -48px; left: 0; right: 0; height: 30px; border-top: 1px solid #d1d5db; color: #6b7280; font-size: 8px; padding-top: 6px; }
        .pagenum:before { content: counter(page); }
        table { width: 100%; border-collapse: collapse; }
        .brand { font-size: 16px; font-weight: bold; color: #0d6efd; }
        .muted { color: #6b7280; }
        .right { text-align: right; }
        h1 { font-size: 18px; margin: 0 0 2px; }
        h2 { font-size: 11px; text-transform: uppercase; letter-spacing: .6px; color: #0d6efd; border-bottom: 1px solid #d1d5db; padding-bottom: 3px; margin: 18px 0 8px; }
        .badge { display: inline-block; padding: 2px 8px; border-radius: 10px; background: #e7f0ff; color: #0a58ca; font-size: 9px; font-weight: bold; }
        .summary td { width: 25%; padding: 6px 8px; border: 1px solid #e5e7eb; vertical-align: top; }
        .summary .label { font-size: 8px; text-transform: uppercase; color: #6b7280; display: block; margin-bottom: 1px; }
        .summary .value { font-size: 11px; font-weight: bold; }
        .list td, .list th { padding: 5px 6px; border-bottom: 1px solid #e5e7eb; text-align: left; vertical-align: top; }
        .list th { background: #f3f4f6; font-size: 8px; text-transform: uppercase; color: #4b5563; }
        .result { font-weight: bold; text-align: right; white-space: nowrap; }
        .photos td { width: 50%; padding: 0 6px 12px 0; vertical-align: top; }
        .photos img { width: 100%; border: 1px solid #d1d5db; }
        .photos .caption { font-size: 8px; color: #6b7280; padding-top: 2px; }
        .signature { margin-top: 24px; page-break-inside: avoid; }
        .signature img { height: 70px; }
        .signature .line { border-top: 1px solid #1f2937; width: 220px; padding-top: 3px; }
        .nobreak { page-break-inside: avoid; }
    </style>
</head>
<body>
    @php($local = fn ($date) => $date?->timezone('America/Bogota')->format('d/m/Y H:i') ?? '—')

    <header>
        <table>
            <tr>
                <td>@if ($logo)<img src="{{ $logo }}" style="height: 32px;" alt="">@else<span class="brand">{{ config('app.name') }}</span>@endif</td>
                <td class="right"><strong>{{ __('Service report') }}</strong><br><span class="muted">{{ __('Order #:id', ['id' => $order->number]) }}</span></td>
            </tr>
        </table>
    </header>

    <footer>
        <table>
            <tr>
                <td>{{ config('app.name') }} · {{ __('Generated on :date', ['date' => now()->timezone('America/Bogota')->format('d/m/Y H:i')]) }}</td>
                <td class="right">{{ __('Page') }} <span class="pagenum"></span></td>
            </tr>
        </table>
    </footer>

    <main>
        <h1>{{ $order->serviceRequest->vehicle->plate }} · {{ $order->company->name }}</h1>
        <p class="muted" style="margin: 0 0 10px;">{{ $order->workshop->name }} &nbsp; <span class="badge">{{ $order->status->label() }}</span></p>

        <table class="summary">
            @foreach (collect([
                __('Vehicle') => $order->serviceRequest->vehicle->plate,
                __('Meter reading') => $order->serviceRequest->vehicle->formatMeter($order->serviceRequest->mileage),
                __('Type') => $order->serviceRequest->type->label(),
                __('Mechanics') => $order->serviceRequest->mechanic->name,
                ...($order->delivered_to ? [__('Delivered to') => $order->delivered_to] : []),
                __('Start') => $local($order->started_at),
                __('Finish') => $local($order->finished_at),
            ])->chunk(3) as $row)
                <tr>
                    @foreach ($row as $label => $value)
                        <td><span class="label">{{ $label }}</span><span class="value">{{ $value }}</span></td>
                    @endforeach
                </tr>
            @endforeach
        </table>

        @if ($order->diagnosis)
            <h2>{{ __('Diagnosis') }}</h2>
            <p style="margin: 0;">{{ $order->diagnosis }}</p>
        @endif

        @if ($order->labors->isNotEmpty())
            <h2>{{ __('Work performed') }}</h2>
            <table class="list">
                @foreach ($order->labors as $labor)
                    <tr><td>{{ $labor->jobType->name }}</td></tr>
                @endforeach
            </table>
        @endif

        @php($used = $order->materialIssues->flatMap->materialIssueLines->map(fn ($line) => [$line, (float) $line->quantity - (float) $line->materialReturnLines->sum('quantity')])->filter(fn ($row) => $row[1] > 0))
        @if ($used->isNotEmpty())
            <h2>{{ __('Materials') }}</h2>
            <table class="list">
                <tr><th>{{ __('Item') }}</th><th>{{ __('Position') }}</th><th class="right">{{ __('Quantity') }}</th></tr>
                @foreach ($used as [$line, $quantity])
                    <tr>
                        <td>{{ $line->batch->purchaseOrderLine->item->name }}</td>
                        <td>{{ $line->position ? __($line->position) : '—' }}</td>
                        <td class="right">{{ $quantity }} {{ $line->batch->purchaseOrderLine->item->unit }}</td>
                    </tr>
                @endforeach
            </table>
        @endif

        @foreach ($order->serviceOrderChecklists as $checklist)
            <h2>{{ __('Checklist') }} · {{ $checklist->stage->label() }}</h2>
            <table class="list">
                @foreach ($checklist->answers as $answer)
                    <tr>
                        <td>{{ $answer->item->description }}@if ($answer->note) <span class="muted">· {{ $answer->note }}</span>@endif</td>
                        <td class="result">{{ $answer->result->label() }}</td>
                    </tr>
                @endforeach
            </table>
        @endforeach

        @if ($photos->isNotEmpty())
            <h2>{{ __('Photos') }}</h2>
            <table class="photos">
                @foreach ($photos->chunk(2) as $pair)
                    <tr>
                        @foreach ($pair as $photo)
                            <td class="nobreak">
                                <img src="{{ $photo['src'] }}" alt="">
                                <div class="caption">{{ $photo['type'] }} · {{ $photo['date'] }}@if ($photo['location']) · GPS {{ $photo['location'] }}@endif</div>
                            </td>
                        @endforeach
                        @if ($pair->count() === 1)<td></td>@endif
                    </tr>
                @endforeach
            </table>
        @endif

        @foreach ($signatures as $signature)
            <div class="signature">
                @if ($signature['src'])<img src="{{ $signature['src'] }}" alt="">@endif
                <div class="line"><strong>{{ $signature['name'] }}</strong><br><span class="muted">{{ $signature['document'] }} · {{ $signature['date'] }}</span></div>
            </div>
        @endforeach
    </main>
</body>
</html>
