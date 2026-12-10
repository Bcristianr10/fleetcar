@extends(request()->hasHeader('X-Modal') ? 'layouts.modal' : 'layouts.home')

@section('contenido')
    <div class="container-fluid px-3 px-lg-4 pb-4 {{ request()->hasHeader('X-Modal') ? '' : 'pt-4' }}">
        @include('partials.page-header', ['title' => __('Receive order #:id', ['id' => $order->id]), 'backUrl' => route('receipts.index'), 'subtitle' => "{$order->supplier->name} · {$order->workshop->name}"])

        <form method="post" action="{{ route('receipts.store', $order) }}" data-receipt-form data-unknown="@lang('That article is not in this order.')" data-camera-error="@lang('The camera could not be opened.')">
            @csrf

            <div class="card bg-surface border rounded-4 mb-3">
                <div class="card-body">
                    <label class="form-label" for="receipt-scan">@lang('Scan to check lines')</label>
                    <div class="input-group">
                        <input type="text" class="form-control" id="receipt-scan" autocomplete="off" autocapitalize="characters" inputmode="text" placeholder="@lang('Scan or type the item code')" data-receipt-code>
                        <button type="button" class="btn btn-outline-primary portal-icon-btn" data-receipt-camera aria-label="@lang('Open camera')"><i class="fa-solid fa-camera"></i></button>
                    </div>
                    <div data-receipt-area></div>
                    <div class="small mt-2 text-body-secondary" data-receipt-status>@lang('Scan each article: only the scanned lines are received.')</div>
                </div>
            </div>
            @foreach ($order->purchaseOrderLines as $line)
                @php($pending = bccomp($line->ordered_quantity, $line->receivedQuantity(), 3) > 0 ? bcsub($line->ordered_quantity, $line->receivedQuantity(), 3) : '0.000')
                <div class="card bg-surface border rounded-4 mb-3" data-receipt-line data-pending="{{ $pending }}" data-codes="{{ json_encode(array_values(array_filter([$line->item->code, \App\Helpers\Ean13::fromId($line->item_id), 'FC-I-'.$line->item_id]))) }}">
                    <div class="card-body">
                        <h2 class="h6 fw-semibold mb-1"><i class="fa-solid fa-circle-check text-success me-1 d-none" data-receipt-check></i>{{ $line->item->name }} <span class="badge rounded-pill bg-body-secondary text-body-secondary">{{ $line->item->type->label() }}</span></h2>
                        <p class="small text-body-secondary">@lang('Ordered'): {{ $line->ordered_quantity }} · @lang('Pending'): {{ $pending }} {{ $line->item->unit }}</p>
                        <div class="row g-3">
                            <div class="col-6 col-md-3">
                                <label class="form-label">@lang('Received quantity')</label>
                                <input type="number" inputmode="decimal" step="0.001" min="0" class="form-control" data-receipt-quantity name="lines[{{ $line->id }}][quantity]" value="{{ old("lines.{$line->id}.quantity", $pending) }}">
                            </div>
                            <div class="col-6 col-md-3">
                                <label class="form-label">@lang('Actual unit cost') ({{ \App\Models\SystemSetting::currencySymbol() }})</label>
                                <input type="number" inputmode="decimal" step="0.01" min="0" class="form-control" name="lines[{{ $line->id }}][actual_unit_cost]" value="{{ old("lines.{$line->id}.actual_unit_cost", $line->estimated_cost) }}">
                            </div>
                            <div class="col-12 col-md-3">
                                <label class="form-label">@lang('Manufacture date')</label>
                                <input type="date" class="form-control" name="lines[{{ $line->id }}][manufactured_on]" value="{{ old("lines.{$line->id}.manufactured_on") }}">
                            </div>
                            <div class="col-12 col-md-3">
                                <label class="form-label">@lang('Expiration date')</label>
                                <input type="date" class="form-control" name="lines[{{ $line->id }}][expires_on]" value="{{ old("lines.{$line->id}.expires_on") }}">
                            </div>
                        </div>
                    </div>
                </div>
            @endforeach

            <div class="d-grid d-md-flex justify-content-md-end gap-2">
                <a class="btn btn-link portal-icon-btn" data-modal-close href="{{ route('receipts.index') }}">@lang('Back')</a>
                <button type="submit" class="btn btn-primary portal-icon-btn">@lang('Register receipt')</button>
            </div>
        </form>
    </div>
@endsection
