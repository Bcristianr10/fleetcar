<div class="card bg-body-tertiary border rounded-4 mb-2" data-row>
    <div class="card-body row g-2 align-items-end p-3">
        <div class="col-12 col-md-6">
            <label class="form-label">@lang('Item')</label>
            <select class="form-select" name="lines[{{ $index }}][item_id]" required>
                <option value="">@lang('Select...')</option>
                @foreach ($items as $id => $text)
                    <option value="{{ $id }}" @selected(($line['item_id'] ?? null) == $id)>{{ $text }}</option>
                @endforeach
            </select>
        </div>
        <div class="col-6 col-md-2">
            <label class="form-label">@lang('Quantity')</label>
            <input type="number" inputmode="decimal" step="0.001" min="0.001" class="form-control" name="lines[{{ $index }}][ordered_quantity]" value="{{ $line['ordered_quantity'] ?? '' }}" required>
        </div>
        <div class="col-6 col-md-3">
            <label class="form-label">@lang('Estimated cost') ({{ \App\Models\SystemSetting::currencySymbol() }})</label>
            <input type="number" inputmode="decimal" step="0.01" min="0" class="form-control" name="lines[{{ $index }}][estimated_cost]" value="{{ $line['estimated_cost'] ?? '' }}">
        </div>
        <div class="col-12 col-md-11">
            <label class="form-label">@lang('Destination')</label>
            <select class="form-select" name="lines[{{ $index }}][destination_ref]">
                <option value="">—</option>
                @foreach ($destinations as $id => $text)
                    <option value="{{ $id }}" @selected((string) ($line['destination_ref'] ?? '') === (string) $id)>{{ $text }}</option>
                @endforeach
            </select>
        </div>
        <div class="col-12 col-md-1 d-grid">
            <button type="button" class="btn btn-outline-danger portal-icon-btn" data-row-remove aria-label="@lang('Remove line')">
                <i class="fa-solid fa-trash"></i>
            </button>
        </div>
    </div>
</div>
