@php
    [$color, $icon] = match ($status) {
        \App\Enums\PurchaseOrderStatusEnum::PendingApproval => ['warning', 'fa-clock'],
        \App\Enums\PurchaseOrderStatusEnum::Approved => ['primary', 'fa-circle-check'],
        \App\Enums\PurchaseOrderStatusEnum::Partial => ['info', 'fa-circle-half-stroke'],
        \App\Enums\PurchaseOrderStatusEnum::Closed => ['success', 'fa-check-double'],
        \App\Enums\PurchaseOrderStatusEnum::Rejected => ['danger', 'fa-circle-xmark'],
        \App\Enums\PurchaseOrderStatusEnum::Cancelled => ['secondary', 'fa-ban'],
    };
@endphp
<span class="badge rounded-pill bg-{{ $color }}-subtle text-{{ $color }}-emphasis border border-{{ $color }}-subtle fw-medium">
    <i class="fa-solid {{ $icon }} me-1"></i>{{ $status->label() }}
</span>
