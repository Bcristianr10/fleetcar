@extends(request()->hasHeader('X-Modal') ? 'layouts.modal' : 'layouts.home')

@section('contenido')
    <div class="container-fluid px-3 px-lg-4 pb-4 {{ request()->hasHeader('X-Modal') ? '' : 'pt-4' }}">
        @include('partials.page-header', ['backUrl' => route('voids.index'), 'title' => __('Void order #:id', ['id' => $void->service_order_id]), 'subtitle' => $void->reason])

        <form method="post" action="{{ route('voids.authorize', $void) }}">
            @csrf
            @if ($lines->isNotEmpty())
                <p class="small text-body-secondary">@lang('This order has material that was not returned. Choose what happens with each one.')</p>
            @endif

            @foreach ($lines as $line)
                <div class="mb-3">
                    <label class="form-label" for="line-{{ $line->id }}">{{ $line->batch->purchaseOrderLine->item->name }} · #{{ $line->batch_id }} · {{ (float) $line->outstanding }} {{ $line->batch->purchaseOrderLine->item->unit }}</label>
                    <select class="form-select" id="line-{{ $line->id }}" name="conditions[{{ $line->id }}]" required>
                        <option value="">—</option>
                        @foreach (\App\Enums\ReturnConditionEnum::cases() as $condition)
                            <option value="{{ $condition->value }}">{{ $condition->label() }}</option>
                        @endforeach
                    </select>
                </div>
            @endforeach

            <div class="d-grid d-md-flex justify-content-md-end gap-2">
                <a class="btn btn-link portal-icon-btn" href="{{ route('voids.index') }}" data-modal-close>@lang('Back')</a>
                <button type="submit" class="btn btn-danger portal-icon-btn">@lang('Void order')</button>
            </div>
        </form>
    </div>
@endsection
