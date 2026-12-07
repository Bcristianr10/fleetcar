<div class="card bg-body-tertiary border rounded-4 mb-2" data-row>
    <div class="card-body row g-2 align-items-end p-3">
        <div class="col-12 col-md-8">
            <label class="form-label">@lang('Batch')</label>
            <select class="form-select" name="lines[{{ $index }}][stock]" required>
                <option value="">@lang('Select...')</option>
                @foreach ($stocks as $stock)
                    <option value="{{ $stock->batch_id }}:{{ $stock->company_id }}" @selected(($line['stock'] ?? null) === "{$stock->batch_id}:{$stock->company_id}")>
                        {{ $stock->batch->purchaseOrderLine->item->name }} · #{{ $stock->batch_id }} · {{ $stock->company->name }} · {{ $stock->available_quantity }}
                    </option>
                @endforeach
            </select>
        </div>
        <div class="col-8 col-md-3">
            <label class="form-label">@lang('Quantity')</label>
            <input type="number" inputmode="decimal" step="0.001" min="0.001" class="form-control" name="lines[{{ $index }}][quantity]" value="{{ $line['quantity'] ?? '' }}" required>
        </div>
        <div class="col-4 col-md-1 d-grid">
            <button type="button" class="btn btn-outline-danger portal-icon-btn" data-row-remove aria-label="@lang('Remove line')">
                <i class="fa-solid fa-trash"></i>
            </button>
        </div>
    </div>
</div>
