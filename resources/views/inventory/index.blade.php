@extends('layouts.home')

@section('contenido')
    <div class="container-fluid px-3 px-lg-4 py-4">
        @include('partials.page-header', ['title' => __('Inventory'), 'subtitle' => __('Available stock by batch, workshop and company.')])

        <form class="row g-2 mb-3" method="get">
            <div class="col-12 col-md-4 col-lg-3">
                <label class="form-label" for="workshop_id">@lang('Workshop')</label>
                <select class="form-select" id="workshop_id" name="workshop_id" data-autosubmit>
                    <option value="">@lang('All')</option>
                    @foreach ($workshops as $id => $text)
                        <option value="{{ $id }}" @selected(request('workshop_id') == $id)>{{ $text }}</option>
                    @endforeach
                </select>
            </div>
            <div class="col-12 col-md-4 col-lg-3">
                <label class="form-label" for="company_id">@lang('Company')</label>
                <select class="form-select" id="company_id" name="company_id" data-autosubmit>
                    <option value="">@lang('All')</option>
                    @foreach ($companies as $id => $text)
                        <option value="{{ $id }}" @selected(request('company_id') == $id)>{{ $text }}</option>
                    @endforeach
                </select>
            </div>
        </form>

        @if ($stocks->isEmpty())
            @include('partials.empty')
        @else
            <input type="search" class="form-control mb-3" placeholder="@lang('Search item')" aria-label="@lang('Search item')" data-inventory-search>
            <div class="accordion" id="inventory-items">
                @foreach ($stocks->groupBy(fn ($stock) => $stock->batch->purchaseOrderLine->item_id)->sortBy(fn ($group) => $group->first()->batch->purchaseOrderLine->item->name) as $itemId => $group)
                    @php
                        $item = $group->first()->batch->purchaseOrderLine->item;
                        $total = $group->sum('available_quantity');
                        $nextExpiry = $group->filter(fn ($stock) => $stock->batch->expires_on && $stock->available_quantity > 0)->min(fn ($stock) => $stock->batch->expires_on);
                    @endphp
                    <div class="accordion-item bg-surface border rounded-4 mb-2 overflow-hidden" data-inventory-item="{{ str($item->name)->lower() }}">
                        <h2 class="accordion-header">
                            <button class="accordion-button collapsed bg-surface gap-2 flex-wrap" type="button" data-bs-toggle="collapse" data-bs-target="#inventory-item-{{ $itemId }}" aria-expanded="false" aria-controls="inventory-item-{{ $itemId }}">
                                <span class="fw-semibold me-auto">{{ $item->name }}</span>
                                <span class="badge rounded-pill bg-info-subtle text-info-emphasis fw-normal">{{ trans_choice(':count batch|:count batches', $group->count()) }}</span>
                                @if ($nextExpiry)
                                    <span @class(['small text-nowrap', 'text-danger fw-semibold' => $nextExpiry->isPast(), 'text-body-secondary' => ! $nextExpiry->isPast()])><i class="fa-solid fa-hourglass-half me-1"></i>{{ $nextExpiry->format('d/m/Y') }}</span>
                                @endif
                                <span @class(['fw-semibold text-nowrap', 'text-danger' => $total < 0])>{{ (float) $total }} {{ $item->unit }}</span>
                            </button>
                        </h2>
                        <div id="inventory-item-{{ $itemId }}" class="accordion-collapse collapse" data-bs-parent="#inventory-items">
                            <div class="accordion-body table-responsive p-3">
                                <table class="table table-hover align-middle w-100 mb-0">
                                    <thead>
                                        <tr>
                                            <th>@lang('Batch')</th>
                                            <th>@lang('Workshop')</th>
                                            <th class="d-none d-md-table-cell">@lang('Company')</th>
                                            <th class="d-none d-md-table-cell">@lang('Expiration date')</th>
                                            <th class="d-none d-md-table-cell">@lang('Unit cost')</th>
                                            <th class="text-end">@lang('Available')</th>
                                            <th class="text-end">@lang('Actions')</th>
                                        </tr>
                                    </thead>
                                    <tbody>
                                        {{-- Primero lo que vence antes (FEFO) y, sin vencimiento, lo más antiguo (FIFO). --}}
                                        @foreach ($group->sortBy(fn ($stock) => ($stock->batch->expires_on?->format('Ymd') ?? '99999999').str_pad($stock->batch_id, 10, '0', STR_PAD_LEFT)) as $stock)
                                            <tr>
                                                <td>#{{ $stock->batch_id }}</td>
                                                <td>{{ $stock->workshop->name }}</td>
                                                <td class="d-none d-md-table-cell">{{ $stock->company->name }}</td>
                                                <td class="d-none d-md-table-cell">{{ $stock->batch->expires_on?->format('d/m/Y') ?? '—' }}</td>
                                                <td class="d-none d-md-table-cell">{{ \App\Models\SystemSetting::money($stock->batch->actual_unit_cost) }}</td>
                                                <td @class(['text-end', 'text-danger fw-semibold' => $stock->available_quantity < 0])>{{ (float) $stock->available_quantity }} {{ $item->unit }}</td>
                                                <td class="text-end text-nowrap">
                                                    <a href="{{ route('scan.label', ['item', $item->id]) }}" data-modal class="btn btn-sm portal-action portal-action-primary" aria-label="@lang('QR and barcode label')" title="@lang('QR and barcode label')">
                                                        <i class="fa-solid fa-qrcode"></i>
                                                    </a>
                                                    @role(\App\Enums\RolesEnum::Admin->value)
                                                        <a href="{{ route('inventory.adjust', $stock->only(['batch_id', 'workshop_id', 'company_id'])) }}" data-modal class="btn btn-sm portal-action portal-action-primary" aria-label="@lang('Adjust stock')" title="@lang('Adjust stock')">
                                                            <i class="fa-solid fa-scale-balanced"></i>
                                                        </a>
                                                    @endrole
                                                </td>
                                            </tr>
                                        @endforeach
                                    </tbody>
                                </table>
                            </div>
                        </div>
                    </div>
                @endforeach
            </div>
        @endif
    </div>
@endsection

@push('scripts')
    <script>
        jQuery('[data-inventory-search]').on('input', function () {
            const term = this.value.trim().toLowerCase();
            jQuery('[data-inventory-item]').each((index, box) => jQuery(box).toggleClass('d-none', !box.dataset.inventoryItem.includes(term)));
        });
    </script>
@endpush
