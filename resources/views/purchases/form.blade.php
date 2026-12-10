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
                </div>
            </div>

            <h2 class="h6 fw-semibold">@lang('Items')</h2>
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
