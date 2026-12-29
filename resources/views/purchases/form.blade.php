@extends(request()->hasHeader('X-Modal') ? 'layouts.modal' : 'layouts.home')

@section('contenido')
    <div class="container-fluid px-3 px-lg-4 pb-4 {{ request()->hasHeader('X-Modal') ? '' : 'pt-4' }}">
        @include('partials.page-header', ['backUrl' => route('purchases.index'), 'title' => $order->exists ? __('Adjust purchase order #:id', ['id' => $order->id]) : __('New order')])

        <form method="post" action="{{ $order->exists ? route('purchases.update', $order) : route('purchases.store') }}"
            data-supplier-items="{{ $supplierItems->toJson() }}" data-last-costs="{{ $lastCosts->toJson() }}">
            @csrf
            @if ($order->exists)
                @method('put')
            @endif

            <div class="card bg-surface border rounded-4 mb-3">
                <div class="card-body row g-3">
                    @foreach (['supplier_id' => [__('Supplier'), $suppliers], 'company_id' => [__('Company'), $companies], 'workshop_id' => [__('Workshop'), $workshops]] as $name => [$label, $options])
                        <div class="col-12 col-md-4">
                            <label class="form-label" for="{{ $name }}">{{ $label }}</label>
                            <select class="form-select @error($name) is-invalid @enderror" id="{{ $name }}" name="{{ $name }}" required>
                                <option value="">@lang('Select...')</option>
                                @foreach ($options as $id => $text)
                                    <option value="{{ $id }}" @selected(old($name, $order->{$name}) == $id)>{{ $text }}</option>
                                @endforeach
                            </select>
                        </div>
                    @endforeach

                    <div class="col-12 col-md-4">
                        <label class="form-label" for="receipt_flow">@lang('Receipt flow')</label>
                        <select class="form-select" id="receipt_flow" name="receipt_flow">
                            @foreach (\App\Enums\ReceiptFlowEnum::options() as $value => $text)
                                <option value="{{ $value }}" @selected(old('receipt_flow', $order->receipt_flow?->value) === $value)>{{ $text }}</option>
                            @endforeach
                        </select>
                    </div>

                    <div class="col-12 col-md-8">
                        <span class="form-label d-block">@lang('Emergency purchase')</span>
                        <label class="form-control portal-switch form-switch" for="is_emergency">
                            <span class="portal-switch-text" data-on="@lang('Yes')" data-off="@lang('No')"></span>
                            <input type="checkbox" class="form-check-input" role="switch" id="is_emergency" name="is_emergency" value="1" @checked(old('is_emergency', $order->is_emergency))>
                        </label>
                    </div>
                </div>
            </div>

            @can(\App\Enums\PermissionsEnum::ManageItems->value)
                <div class="card bg-surface border rounded-4 mb-3 d-none" data-quick-item-panel data-url="{{ route('purchases.items.store') }}">
                    <div class="card-body row g-2">
                        <h2 class="h6 fw-semibold mb-0">@lang('New item')</h2>
                        <div class="col-12 d-none" data-quick-item-error><div class="alert alert-danger py-2 mb-0"></div></div>
                        <div class="col-12 col-md-6">
                            <label class="form-label" for="quick-name">@lang('Name')</label>
                            <input type="text" class="form-control" id="quick-name" data-quick="name" maxlength="150">
                        </div>
                        <div class="col-12 col-md-6">
                            <label class="form-label" for="quick-type">@lang('Type')</label>
                            <select class="form-select" id="quick-type" data-quick="type">
                                @foreach (\App\Enums\ItemTypeEnum::cases() as $type)
                                    <option value="{{ $type->value }}">{{ $type->label() }}</option>
                                @endforeach
                            </select>
                        </div>
                        <div class="col-6 col-md-4">
                            <label class="form-label" for="quick-unit">@lang('Inventory unit')</label>
                            <input type="text" class="form-control" id="quick-unit" data-quick="unit" maxlength="20" value="{{ __('Unit') }}">
                        </div>
                        <div class="col-6 col-md-4">
                            <label class="form-label" for="quick-purchase-unit">@lang('Purchase unit')</label>
                            <input type="text" class="form-control" id="quick-purchase-unit" data-quick="purchase_unit" maxlength="20">
                        </div>
                        <div class="col-12 col-md-4">
                            <label class="form-label" for="quick-factor">@lang('Units per purchase unit')</label>
                            <input type="number" inputmode="decimal" step="0.001" min="0.001" class="form-control" id="quick-factor" data-quick="conversion_factor" value="1">
                        </div>
                        <div class="col-12 d-grid d-md-flex justify-content-md-end gap-2">
                            <button type="button" class="btn btn-link portal-icon-btn" data-quick-item-cancel>@lang('Cancel')</button>
                            <button type="button" class="btn btn-primary portal-icon-btn" data-quick-item-save>@lang('Save')</button>
                        </div>
                    </div>
                </div>
            @endcan

            <h2 class="h6 fw-semibold">@lang('Items')</h2>
            <p class="small text-body-secondary">@lang('Payment terms come from the supplier. Credit purchases need a plate or "Contingency / Stock" on every line.')</p>
            <div data-rows>
                @foreach ($lines as $index => $line)
                    @include('purchases.line', ['index' => $index, 'line' => $line])
                @endforeach
            </div>
            <template data-row-template>
                @include('purchases.line', ['index' => '__INDEX__', 'line' => []])
            </template>

            <div class="d-grid d-md-flex gap-2 mt-3">
                <button type="button" class="btn btn-outline-primary portal-icon-btn me-md-auto" data-row-add>
                    <i class="fa-solid fa-plus me-1"></i>@lang('Add line')
                </button>
                <a class="btn btn-link portal-icon-btn" data-modal-close href="{{ route('purchases.index') }}">@lang('Back')</a>
                <button type="submit" class="btn btn-primary portal-icon-btn">@lang('Send for approval')</button>
            </div>
        </form>
    </div>
@endsection
