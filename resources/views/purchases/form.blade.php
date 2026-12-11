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
                    <div class="col-12 col-md-4">
                        <label class="form-label" for="payment_terms">@lang('Payment terms')</label>
                        <select class="form-select" id="payment_terms" name="payment_terms">
                            <option value="">@lang('According to the supplier')</option>
                            @foreach (\App\Enums\PaymentTermsEnum::options() as $value => $text)
                                <option value="{{ $value }}" @selected(old('payment_terms', $order->payment_terms?->value) === $value)>{{ $text }}</option>
                            @endforeach
                        </select>
                    </div>
                    <div class="col-12 col-md-4">
                        <span class="form-label d-block">@lang('Emergency purchase')</span>
                        <label class="form-control portal-switch form-switch" for="is_emergency">
                            <span class="portal-switch-text" data-on="@lang('Yes')" data-off="@lang('No')"></span>
                            <input type="checkbox" class="form-check-input" role="switch" id="is_emergency" name="is_emergency" value="1" @checked(old('is_emergency', $order->is_emergency))>
                        </label>
                    </div>
                </div>
            </div>

            <h2 class="h6 fw-semibold">@lang('Items')</h2>
            <p class="small text-body-secondary">@lang('Credit purchases need a plate or "Contingency / Stock" on every line.')</p>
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
