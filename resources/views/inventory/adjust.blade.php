@extends(request()->hasHeader('X-Modal') ? 'layouts.modal' : 'layouts.home')

@section('contenido')
    <div class="container-fluid px-3 px-lg-4 pb-4 {{ request()->hasHeader('X-Modal') ? '' : 'pt-4' }}">
        @include('partials.page-header', ['backUrl' => route('inventory.index'), 'title' => __('Adjust stock'), 'subtitle' => $stock->batch->purchaseOrderLine->item->name.' · #'.$stock->batch_id.' · '.$stock->workshop->name.' · '.$stock->company->name])

        <form method="post" action="{{ route('inventory.adjust.update', $stock->only(['batch_id', 'workshop_id', 'company_id'])) }}">
            @csrf
            <label class="form-label" for="quantity">@lang('Correct quantity') ({{ $stock->batch->purchaseOrderLine->item->unit }})</label>
            <input type="number" inputmode="decimal" min="0" step="0.001" class="form-control mb-3" id="quantity" name="quantity" value="{{ max(0, (float) $stock->available_quantity) }}" required>
            <label class="form-label" for="reason">@lang('Reason')</label>
            <textarea class="form-control mb-3" id="reason" name="reason" rows="2" maxlength="500" required></textarea>
            <div class="d-grid d-md-flex justify-content-md-end gap-2">
                <a class="btn btn-link portal-icon-btn" href="{{ route('inventory.index') }}" data-modal-close>@lang('Back')</a>
                <button type="submit" class="btn btn-primary portal-icon-btn">@lang('Save')</button>
            </div>
        </form>
    </div>
@endsection
