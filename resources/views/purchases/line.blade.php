<div class="card bg-body-tertiary border rounded-4 mb-2" data-row data-conv>
    <div class="card-body row g-2 align-items-end p-3">
        <div class="col-12 col-md-6">
            <label class="form-label">@lang('Item')</label>
            <div class="input-group">
                <select class="form-select" name="lines[{{ $index }}][item_id]" required>
                    <option value="">@lang('Select...')</option>
                    @foreach ($items as $id => $text)
                        <option value="{{ $id }}" data-unit="{{ $itemMeta[$id]['unit'] }}" data-purchase-unit="{{ $itemMeta[$id]['purchase_unit'] }}" data-factor="{{ $itemMeta[$id]['factor'] }}" @selected(($line['item_id'] ?? null) == $id)>{{ $text }}</option>
                    @endforeach
                </select>
                @can(\App\Enums\PermissionsEnum::ManageItems->value)
                    <button type="button" class="btn btn-outline-primary portal-icon-btn" data-quick-item aria-label="@lang('New item')" title="@lang('New item')"><i class="fa-solid fa-plus"></i></button>
                @endcan
            </div>
        </div>
        <div class="col-6 col-md-2">
            <label class="form-label">@lang('Quantity')</label>
            <input type="number" inputmode="decimal" step="0.001" min="0.001" class="form-control" name="lines[{{ $index }}][ordered_quantity]" data-conv-quantity value="{{ $line['ordered_quantity'] ?? '' }}" required>
        </div>
        <div class="col-6 col-md-2">
            <label class="form-label">@lang('Purchase unit')</label>
            <input type="text" class="form-control" maxlength="20" name="lines[{{ $index }}][purchase_unit]" data-conv-unit value="{{ $line['purchase_unit'] ?? '' }}">
        </div>
        <div class="col-6 col-md-2">
            <label class="form-label">@lang('Units per purchase unit')</label>
            <input type="number" inputmode="decimal" step="0.001" min="0.001" class="form-control" name="lines[{{ $index }}][conversion_factor]" data-conv-factor value="{{ $line['conversion_factor'] ?? 1 }}" required>
        </div>
        <div class="col-6 col-md-3">
            <label class="form-label">@lang('Cost per purchase unit') ({{ \App\Models\SystemSetting::currencySymbol() }})</label>
            <input type="number" inputmode="decimal" step="0.0001" min="0" class="form-control" name="lines[{{ $index }}][estimated_cost]" data-conv-cost value="{{ $line['estimated_cost'] ?? '' }}">
        </div>
        <div class="col-12 col-md-9">
            <label class="form-label">@lang('Destination')</label>
            <select class="form-select" name="lines[{{ $index }}][destination_ref]">
                <option value="">—</option>
                @foreach ($destinations as $id => $text)
                    <option value="{{ $id }}" @selected((string) ($line['destination_ref'] ?? '') === (string) $id)>{{ $text }}</option>
                @endforeach
            </select>
        </div>
        <div class="col-12 col-md-3 d-flex align-items-center justify-content-between gap-2">
            <span class="small text-body-secondary" data-conv-summary></span>
            <button type="button" class="btn btn-outline-danger portal-icon-btn" data-row-remove aria-label="@lang('Remove line')">
                <i class="fa-solid fa-trash"></i>
            </button>
        </div>
    </div>
</div>
