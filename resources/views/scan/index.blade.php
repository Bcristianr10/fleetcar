@extends('layouts.home')

@section('contenido')
    <div class="container-fluid px-3 px-lg-4 py-4">
        @include('partials.page-header', ['title' => __('Scan'), 'subtitle' => __('Read the code of a vehicle or item.')])

        <div class="row">
            <div class="col-12 col-md-8 col-lg-6">
                <form method="get" action="{{ route('scan.index') }}" class="mb-3" data-scan-form data-scan-error="@lang('The camera could not be opened.')">
                    <div data-scan-area></div>
                    <label class="form-label" for="code">@lang('Code')</label>
                    <div class="input-group">
                        <input type="text" class="form-control" id="code" name="code" value="{{ $code }}" autocapitalize="characters" autocomplete="off" required>
                        <button type="submit" class="btn btn-outline-primary portal-icon-btn" aria-label="@lang('Search')"><i class="fa-solid fa-magnifying-glass"></i></button>
                    </div>
                    <button type="button" class="btn btn-primary portal-icon-btn w-100 mt-2" data-scan-camera><i class="fa-solid fa-camera me-1"></i>@lang('Open camera')</button>
                </form>

                @if ($code !== '' && ! $record)
                    <div class="alert alert-warning">@lang('No record has that code.')</div>
                @endif

                @if ($record)
                    <div class="card bg-surface border rounded-4 mb-3">
                        <div class="card-body">
                            <div class="small text-body-secondary">{{ $type->label() }}</div>
                            <a href="{{ route('scan.label', [strtolower($type->value), $record->id]) }}" data-modal class="btn btn-outline-primary portal-icon-btn float-end ms-2"><i class="fa-solid fa-print me-1"></i>@lang('Print codes')</a>
                            @if ($type === \App\Enums\ScanCodeTypeEnum::Vehicle)
                                <div class="h5 mb-1 d-flex align-items-center gap-2"><x-fleet-icon :vehicle="$record"/>{{ $record->plate }}</div>
                                <div class="mb-2">{{ $record->formatMeter() }}</div>
                                @can(\App\Enums\PermissionsEnum::ViewVehicles->value)
                                    <a class="btn btn-outline-primary portal-icon-btn" href="{{ route('vehicles.history', $record) }}" data-modal>@lang('Vehicle history')</a>
                                @endcan
                            @else
                                @if ($type === \App\Enums\ScanCodeTypeEnum::Item)
                                    <div class="h5 mb-1">{{ $record->name }}</div>
                                    <div class="small text-body-secondary">
                                        @if ($record->code)<span class="font-monospace me-2">{{ $record->code }}</span>@endif{{ $record->type->label() }} · {{ $record->unit }}
                                    </div>
                                    @if ($record->lifespan_km || $record->lifespan_days)
                                        <div class="small mt-1">@lang('Lifespan'): {{ collect([$record->lifespan_km ? number_format($record->lifespan_km).' km' : null, $record->lifespan_days ? $record->lifespan_days.' '.__('days') : null])->filter()->implode(' / ') }}</div>
                                    @endif
                                    <div class="fw-semibold mt-2">@lang('Total available'): {{ (float) $stocks->sum('available_quantity') }} {{ $record->unit }}</div>
                                @else
                                    <div class="h5 mb-0">{{ $record->purchaseOrderLine->item->name.' · #'.$record->id }}</div>
                                @endif
                            @endif
                        </div>
                    </div>

                    @if ($type !== \App\Enums\ScanCodeTypeEnum::Vehicle)
                        <ul class="list-group">
                            @forelse ($stocks->groupBy(fn ($stock) => $stock->workshop_id.':'.$stock->company_id) as $layers)
                                <li class="list-group-item bg-surface d-flex justify-content-between gap-2">
                                    <span>{{ $layers->first()->workshop->name }} · {{ $layers->first()->company->name }}</span>
                                    <span class="text-nowrap">{{ (float) $layers->sum('available_quantity') }} {{ $layers->first()->batch->purchaseOrderLine->item->unit }}</span>
                                </li>
                            @empty
                                <li class="list-group-item bg-surface text-body-secondary">@lang('No stock available.')</li>
                            @endforelse
                        </ul>
                    @endif

                    @if ($type === \App\Enums\ScanCodeTypeEnum::Item)
                        @can(\App\Enums\PermissionsEnum::ReceiveGoods->value)
                            <div class="card bg-surface border rounded-4 mt-3">
                                <div class="card-body">
                                    <h2 class="h6 mb-3"><i class="fa-solid fa-boxes-packing me-1"></i>@lang('Receive stock')</h2>
                                    @if ($openLines->isEmpty())
                                        <div class="text-body-secondary small">@lang('There is no approved purchase order waiting for this item.')</div>
                                    @else
                                        <form method="post" action="{{ route('scan.receive') }}" data-scan-receive>
                                            @csrf
                                            <input type="hidden" name="code" value="{{ $code }}">
                                            <div class="mb-3">
                                                <label class="form-label" for="line_id">@lang('Receive into')</label>
                                                <select class="form-select" id="line_id" name="line_id" required>
                                                    @if ($openLines->count() > 1)
                                                        <option value="" data-cost="">@lang('Select the workshop and order')</option>
                                                    @endif
                                                    @foreach ($openLines as $line)
                                                        <option value="{{ $line->id }}" data-cost="{{ $line->estimated_cost }}" @selected((int) old('line_id') === $line->id)>
                                                            {{ $line->purchaseOrder->workshop->name }} · #{{ $line->purchase_order_id }} · {{ $line->purchaseOrder->supplier->name }} · {{ (float) $line->receivedQuantity() }}/{{ (float) $line->ordered_quantity }} {{ $record->unit }}
                                                        </option>
                                                    @endforeach
                                                </select>
                                                <div class="form-text">@lang('The stock goes to the workshop of the selected order.')</div>
                                            </div>
                                            <div class="row g-3">
                                                <div class="col-12 col-sm-6">
                                                    <label class="form-label" for="quantity">@lang('Quantity') ({{ $record->unit }})</label>
                                                    <input type="number" class="form-control @error('quantity') is-invalid @enderror" id="quantity" name="quantity" value="{{ old('quantity') }}" min="0.001" step="0.001" inputmode="decimal" required>
                                                    @error('quantity')<div class="invalid-feedback">{{ $message }}</div>@enderror
                                                </div>
                                                <div class="col-12 col-sm-6">
                                                    <label class="form-label" for="actual_unit_cost">@lang('Actual unit cost')</label>
                                                    <input type="number" class="form-control @error('actual_unit_cost') is-invalid @enderror" id="actual_unit_cost" name="actual_unit_cost" value="{{ old('actual_unit_cost', $openLines->count() === 1 ? $openLines->first()->estimated_cost : '') }}" min="0" step="0.01" inputmode="decimal" required>
                                                    @error('actual_unit_cost')<div class="invalid-feedback">{{ $message }}</div>@enderror
                                                </div>
                                            </div>
                                            <button type="submit" class="btn btn-primary portal-icon-btn w-100 mt-3"><i class="fa-solid fa-check me-1"></i>@lang('Register receipt')</button>
                                        </form>
                                    @endif
                                </div>
                            </div>
                        @endcan
                    @endif
                @endif
            </div>
        </div>
    </div>
@endsection

@push('scripts')
    <script type="module">
        const $ = window.jQuery;
        $('[data-scan-receive] select[name=line_id]').on('change', function () {
            $('#actual_unit_cost').val($(this).find(':selected').data('cost'));
        });
    </script>
@endpush
