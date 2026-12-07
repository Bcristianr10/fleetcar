<div class="card bg-body-tertiary border rounded-4 mb-2" data-row>
    <div class="card-body row g-2 align-items-center p-3">
        <input type="hidden" name="points[{{ $index }}][id]" value="{{ $point['id'] ?? '' }}">
        <div class="col-12 col-md">
            <input type="text" class="form-control" name="points[{{ $index }}][description]" value="{{ $point['description'] ?? '' }}"
                maxlength="200" placeholder="@lang('Description')" aria-label="@lang('Description')" required>
        </div>
        <div class="col-8 col-md-auto">
            <label class="form-check portal-icon-btn d-flex align-items-center gap-2 mb-0">
                <input type="checkbox" class="form-check-input mt-0" name="points[{{ $index }}][required]" value="1" @checked(! empty($point['required']))>
                @lang('Required')
            </label>
        </div>
        <div class="col-4 col-md-auto text-end">
            <button type="button" class="btn portal-action portal-action-danger" data-row-remove aria-label="@lang('Remove line')">
                <i class="fa-solid fa-trash"></i>
            </button>
        </div>
    </div>
</div>
