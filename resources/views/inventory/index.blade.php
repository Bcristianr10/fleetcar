@extends('layouts.home')

@section('contenido')
    <div class="container-fluid px-3 px-lg-4 py-4">
        @include('partials.page-header', ['title' => __('Inventory'), 'subtitle' => __('Available stock by workshop and company.')])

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
            <div class="card bg-surface border rounded-4">
                <div class="card-body table-responsive p-3">
                    <table class="table align-middle w-100 mb-0">
                        <thead>
                            <tr>
                                <th>@lang('Item')</th>
                                <th class="d-none d-md-table-cell">@lang('Locations')</th>
                                <th class="text-end">@lang('Available')</th>
                                <th class="text-end" aria-hidden="true"></th>
                            </tr>
                        </thead>
                        @foreach ($stocks->groupBy(fn ($stock) => $stock->batch->purchaseOrderLine->item_id)->sortBy(fn ($group) => $group->first()->batch->purchaseOrderLine->item->name) as $itemId => $group)
                            @php
                                $item = $group->first()->batch->purchaseOrderLine->item;
                                $total = $group->sum('available_quantity');
                                $places = $group->groupBy(fn ($stock) => $stock->workshop_id.':'.$stock->company_id);
                            @endphp
                            <tbody data-inventory-item="{{ str($item->name)->lower() }}">
                                <tr class="portal-clickable" role="button" tabindex="0" data-bs-toggle="collapse" data-bs-target="#inventory-item-{{ $itemId }}" aria-expanded="false" aria-controls="inventory-item-{{ $itemId }}">
                                    <td class="fw-semibold">{{ $item->name }}</td>
                                    <td class="d-none d-md-table-cell">{{ trans_choice(':count location|:count locations', $places->count()) }}</td>
                                    <td @class(['text-end text-nowrap fw-semibold', 'text-danger' => $total < 0])>{{ (float) $total }} {{ $item->unit }}</td>
                                    <td class="text-end text-body-secondary"><i class="fa-solid fa-chevron-down"></i></td>
                                </tr>
                                <tr class="collapse" id="inventory-item-{{ $itemId }}">
                                    <td colspan="4" class="p-0 border-0">
                                        <div class="table-responsive bg-body-tertiary rounded-3 m-2">
                                            <table class="table table-sm align-middle w-100 mb-0">
                                                <thead>
                                                    <tr>
                                                        <th>@lang('Workshop')</th>
                                                        <th class="d-none d-md-table-cell">@lang('Company')</th>
                                                        <th class="d-none d-md-table-cell">@lang('Unit cost')</th>
                                                        <th class="text-end">@lang('Available')</th>
                                                        <th class="text-end">@lang('Actions')</th>
                                                    </tr>
                                                </thead>
                                                <tbody>
                                                    @foreach ($places as $layers)
                                                        @php
                                                            $stock = $layers->first();
                                                            $quantity = $layers->sum('available_quantity');
                                                            $next = $layers->sortBy('batch_id')->first(fn ($layer) => $layer->available_quantity > 0) ?? $layers->sortBy('batch_id')->last();
                                                        @endphp
                                                        <tr>
                                                            <td>{{ $stock->workshop->name }}</td>
                                                            <td class="d-none d-md-table-cell">{{ $stock->company->name }}</td>
                                                            {{-- Costo de lo que se consume primero (FIFO). --}}
                                                            <td class="d-none d-md-table-cell">{{ \App\Models\SystemSetting::money($next->batch->actual_unit_cost) }}</td>
                                                            <td @class(['text-end text-nowrap', 'text-danger fw-semibold' => $quantity < 0])>{{ (float) $quantity }} {{ $item->unit }}</td>
                                                            <td class="text-end text-nowrap">
                                                                <a href="{{ route('scan.label', ['item', $item->id]) }}" data-modal class="btn btn-sm portal-action portal-action-primary" aria-label="@lang('QR and barcode label')" title="@lang('QR and barcode label')">
                                                                    <i class="fa-solid fa-qrcode"></i>
                                                                </a>
                                                                @role(\App\Enums\RolesEnum::Admin->value)
                                                                    <a href="{{ route('inventory.adjust', ['item_id' => $item->id, 'workshop_id' => $stock->workshop_id, 'company_id' => $stock->company_id]) }}" data-modal class="btn btn-sm portal-action portal-action-primary" aria-label="@lang('Adjust stock')" title="@lang('Adjust stock')">
                                                                        <i class="fa-solid fa-scale-balanced"></i>
                                                                    </a>
                                                                @endrole
                                                            </td>
                                                        </tr>
                                                    @endforeach
                                                </tbody>
                                            </table>
                                        </div>
                                    </td>
                                </tr>
                            </tbody>
                        @endforeach
                    </table>
                </div>
            </div>
        @endif
    </div>
@endsection

@push('scripts')
    <script>
        jQuery('[data-inventory-search]').on('input', function () {
            const term = this.value.trim().toLowerCase();
            jQuery('tbody[data-inventory-item]').each((index, box) => jQuery(box).toggleClass('d-none', !box.dataset.inventoryItem.includes(term)));
        });
        // Teclado: Enter o espacio abren la fila.
        jQuery(document).on('keydown', '[data-bs-toggle="collapse"][role="button"]', function (event) {
            if (event.key === 'Enter' || event.key === ' ') {
                event.preventDefault();
                this.click();
            }
        });
        // El chevron gira al abrir la fila.
        jQuery(document).on('show.bs.collapse hide.bs.collapse', '[id^="inventory-item-"]', function (event) {
            jQuery(this).prev().find('.fa-chevron-down').toggleClass('fa-rotate-180', event.type === 'show');
        });
    </script>
@endpush
