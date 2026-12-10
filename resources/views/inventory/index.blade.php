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
            <div class="card bg-surface border rounded-4">
                <div class="card-body table-responsive p-3">
                    <table class="table table-hover align-middle w-100" data-datatable>
                        <thead>
                            <tr>
                            <th>@lang('Item')</th>
                            <th class="d-none d-md-table-cell">@lang('Batch')</th>
                            <th>@lang('Workshop')</th>
                            <th class="d-none d-md-table-cell">@lang('Company')</th>
                            <th class="d-none d-md-table-cell">@lang('Expiration date')</th>
                            <th class="d-none d-md-table-cell">@lang('Unit cost')</th>
                            <th class="text-end">@lang('Available')</th>
                                <th class="text-end no-sort">@lang('Actions')</th>
                            </tr>
                        </thead>
                        <tbody>
                            @foreach ($stocks as $stock)
                                <tr>
                                    <td>{{ $stock->batch->purchaseOrderLine->item->name }}</td>
                                    <td class="d-none d-md-table-cell">#{{ $stock->batch_id }}</td>
                                    <td>{{ $stock->workshop->name }}</td>
                                    <td class="d-none d-md-table-cell">{{ $stock->company->name }}</td>
                                    <td class="d-none d-md-table-cell" data-order="{{ $stock->batch->expires_on?->timestamp }}">{{ $stock->batch->expires_on?->format('d/m/Y') ?? '—' }}</td>
                                    <td class="d-none d-md-table-cell">{{ \App\Models\SystemSetting::money($stock->batch->actual_unit_cost) }}</td>
                                    <td @class(['text-end', 'text-danger fw-semibold' => $stock->available_quantity < 0]) data-order="{{ $stock->available_quantity }}">{{ $stock->available_quantity }} {{ $stock->batch->purchaseOrderLine->item->unit }}</td>
                                    <td class="text-end text-nowrap">
                                        <a href="{{ route('scan.label', ['item', $stock->batch->purchaseOrderLine->item_id]) }}" data-modal class="btn btn-sm portal-action portal-action-primary" aria-label="@lang('QR and barcode label')" title="@lang('QR and barcode label')">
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
        @endif
    </div>
@endsection
