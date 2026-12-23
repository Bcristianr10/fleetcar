@extends('layouts.home')

@section('contenido')
    <div class="container-fluid px-3 px-lg-4 py-4">
        @php($user = auth()->user())
        @include('partials.page-header', ['title' => __('Purchase order #:id', ['id' => $order->id]), 'backUrl' => route('purchases.index')])
        <div class="mb-3">@include('partials.status-badge', ['status' => $order->status])</div>

        @if ($order->rejection_reason)
            <div class="alert alert-danger"><strong>@lang('Rejection reason'):</strong> {{ $order->rejection_reason }}</div>
        @endif

        <div class="card bg-surface border rounded-4 mb-3">
            <dl class="card-body row g-3 mb-0">
                @foreach ([__('Supplier') => $order->supplier->name, __('Company') => $order->company->name, __('Workshop') => $order->workshop->name,
                    __('Date') => $order->date->timezone('America/Bogota')->format('d/m/Y H:i'), __('Created by') => $order->createdBy->name, __('Approved by') => $order->approvedBy?->name ?? '—',
                    __('Receipt flow') => $order->receipt_flow->label(), __('Payment terms') => $order->payment_terms->label()]
                    + ($order->is_emergency ? [__('Emergency purchase') => $order->serviceOrder ? $order->serviceOrder->serviceRequest->vehicle->plate.' · '.__('Order #:id', ['id' => $order->service_order_id]) : __('Yes')] : []) as $label => $value)
                    <div class="col-6 col-md-4">
                        <dt class="small text-body-secondary fw-normal">{{ $label }}</dt>
                        <dd class="fw-medium mb-0">{{ $value }}</dd>
                    </div>
                @endforeach
            </dl>
        </div>

        <div class="card bg-surface border rounded-4 overflow-hidden mb-3">
            <div class="table-responsive">
                <table class="table align-middle mb-0">
                    <thead>
                        <tr>
                            <th>@lang('Item')</th>
                            <th class="text-end">@lang('Ordered')</th>
                            <th class="text-end">@lang('Received')</th>
                            <th class="text-end d-none d-md-table-cell">@lang('Estimated cost')</th>
                        </tr>
                    </thead>
                    <tbody>
                        @foreach ($order->purchaseOrderLines as $line)
                            <tr>
                                <td>{{ $line->item->name }} <span class="text-body-secondary">({{ $line->item->unit }})</span>
                                    @if ($line->destination)
                                        <div class="small text-body-secondary">@lang('Destination'): {{ $line->vehicle?->plate ?? $line->destination->label() }}</div>
                                    @endif
                                </td>
                                <td class="text-end">{{ (float) $line->ordered_quantity }} {{ $line->purchaseUnitLabel() }}@if ($line->conversion_factor != 1)<div class="small text-body-secondary">× {{ (float) $line->conversion_factor }} {{ $line->item->unit }}</div>@endif</td>
                                <td class="text-end">{{ (float) $line->receivedQuantity() }}</td>
                                <td class="text-end d-none d-md-table-cell">{{ \App\Models\SystemSetting::money($line->estimated_cost) }}</td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
        </div>

        @if ($order->goodsReceipts->isNotEmpty())
            <h2 class="h6 fw-semibold">@lang('Receipts')</h2>
            <ul class="list-group mb-3">
                @foreach ($order->goodsReceipts as $receipt)
                    <li class="list-group-item bg-surface d-flex flex-wrap align-items-center justify-content-between gap-2">
                        <span>#{{ $receipt->id }} · {{ $receipt->received_at->timezone('America/Bogota')->format('d/m/Y H:i') }} · {{ $receipt->receivedBy->name }} @if ($receipt->reference) · {{ $receipt->reference }} @endif</span>
                        @if ($receipt->attachments->isNotEmpty())
                            <div class="row g-2 w-100">
                                @foreach ($receipt->attachments as $attachment)
                                    <div class="col-6 col-md-4 col-lg-3">
                                        <div class="border rounded-3 p-2 h-100 d-flex flex-column gap-2">
                                            <a href="{{ route('purchases.invoice', $attachment) }}" target="_blank" rel="noopener" class="d-flex align-items-center justify-content-center ratio ratio-4x3 bg-body-secondary rounded-2 overflow-hidden text-decoration-none">
                                                @if (preg_match('/\.(jpe?g|png)$/i', $attachment->file_url))
                                                    <img src="{{ route('purchases.invoice', $attachment) }}" alt="@lang('Invoice') {{ $loop->iteration }}" class="img-fluid object-fit-cover" loading="lazy">
                                                @else
                                                    <span class="d-flex flex-column align-items-center justify-content-center"><i class="fa-solid fa-file-pdf fa-2x"></i><span class="small">PDF</span></span>
                                                @endif
                                            </a>
                                            <div class="d-flex align-items-center justify-content-between gap-2">
                                                <span class="small text-truncate">@lang('Invoice') {{ $loop->iteration }}</span>
                                                @can(\App\Enums\PermissionsEnum::ReceiveGoods->value)
                                                    <form method="post" action="{{ route('receipts.invoice.destroy', $attachment) }}" data-confirm="@lang('Delete this invoice file? This cannot be undone.')" data-confirm-button="@lang('Delete')">
                                                        @csrf
                                                        @method('delete')
                                                        <button type="submit" class="btn btn-sm btn-outline-danger portal-icon-btn" aria-label="@lang('Delete')"><i class="fa-solid fa-trash"></i></button>
                                                    </form>
                                                @endcan
                                            </div>
                                        </div>
                                    </div>
                                @endforeach
                            </div>
                        @endif
                        @can(\App\Enums\PermissionsEnum::ReceiveGoods->value)
                            <a class="btn btn-sm btn-outline-primary portal-icon-btn d-inline-flex align-items-center gap-2" href="{{ route('receipts.labels', $receipt) }}"><i class="fa-solid fa-qrcode"></i>@lang('QR labels')</a>
                        @endcan
                    </li>
                @endforeach
            </ul>
        @endif

        @if ($order->status === \App\Enums\PurchaseOrderStatusEnum::PendingApproval && $user->can(\App\Enums\PermissionsEnum::ApprovePurchaseOrders->value))
            @include('partials.decision-help', [
                'why' => __('Every new or adjusted purchase order needs approval.'),
                'approve' => __('The goods can be received. Stock changes only when they are received.'),
                'reject' => __('It goes back to its creator, who can adjust it and send it again.'),
            ])
        @endif

        <div class="d-grid d-md-flex gap-2">
            @can(\App\Enums\PermissionsEnum::ManagePurchaseOrders->value)
                <a class="btn btn-outline-primary portal-icon-btn" href="{{ route('purchases.create', ['from' => $order->id]) }}" data-modal>@lang('Duplicate')</a>
            @endcan

            @if ($order->isReceivable() && $user->can(\App\Enums\PermissionsEnum::ManagePurchaseOrders->value))
                <form class="d-grid" method="post" action="{{ route('purchases.close', $order) }}" data-confirm="@lang('Close this order without receiving the rest?')" data-confirm-button="@lang('Close pending balance')" data-confirm-reason>
                    @csrf
                    <button class="btn btn-outline-danger portal-icon-btn">@lang('Close pending balance')</button>
                </form>
            @endif

            @if ($order->isEditable() && $user->can(\App\Enums\PermissionsEnum::ManagePurchaseOrders->value))
                <form class="d-grid" method="post" action="{{ route('purchases.cancel', $order) }}" data-confirm="@lang('Cancel this purchase order?')" data-confirm-button="@lang('Cancel order')">
                    @csrf
                    <button class="btn btn-outline-danger portal-icon-btn">@lang('Cancel order')</button>
                </form>
                <a class="btn btn-outline-primary portal-icon-btn" href="{{ route('purchases.edit', $order) }}" data-modal>@lang('Adjust')</a>
            @endif

            @if ($order->status === \App\Enums\PurchaseOrderStatusEnum::PendingApproval && $user->can(\App\Enums\PermissionsEnum::ApprovePurchaseOrders->value))
                <button type="button" class="btn btn-danger portal-icon-btn" data-bs-toggle="modal" data-bs-target="#reject-modal">@lang('Reject')</button>
                @if ($order->created_by !== $user->id || $user->can(\App\Enums\PermissionsEnum::ApproveOwnPurchaseOrders->value))
                    <form class="d-grid" method="post" action="{{ route('purchases.approve', $order) }}">
                        @csrf
                        <button class="btn btn-primary portal-icon-btn">@lang('Approve')</button>
                    </form>
                @endif
            @endif

            @if ($order->isReceivable() && $user->can(\App\Enums\PermissionsEnum::ReceiveGoods->value))
                <a class="btn btn-primary portal-icon-btn" href="{{ route('receipts.create', $order) }}" data-modal>@lang('Receive')</a>
            @endif
        </div>

        <div class="modal fade" id="reject-modal" tabindex="-1" aria-labelledby="reject-title" aria-hidden="true">
            <div class="modal-dialog modal-dialog-centered">
                <form class="modal-content bg-surface" method="post" action="{{ route('purchases.reject', $order) }}">
                    @csrf
                    <div class="modal-header">
                        <h2 class="modal-title h6 fw-semibold" id="reject-title">@lang('Reject')</h2>
                        <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="@lang('Close')"></button>
                    </div>
                    <div class="modal-body">
                        <label class="form-label" for="reason">@lang('Rejection reason')</label>
                        <textarea class="form-control" id="reason" name="reason" rows="3" maxlength="500" required></textarea>
                    </div>
                    <div class="modal-footer">
                        <button class="btn btn-danger portal-icon-btn">@lang('Reject')</button>
                    </div>
                </form>
            </div>
        </div>
    </div>
@endsection
