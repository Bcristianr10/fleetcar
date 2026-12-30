@extends(request()->hasHeader('X-Modal') ? 'layouts.modal' : 'layouts.home')

@section('contenido')
    <div class="container-fluid px-3 px-lg-4 pb-4 {{ request()->hasHeader('X-Modal') ? '' : 'pt-4' }}">
        @include('partials.page-header', ['backUrl' => route('asset-loans.index'), 'title' => $loan->exists ? __('Edit loan') : __('New loan')])

        <form method="post" enctype="multipart/form-data" action="{{ $loan->exists ? route('asset-loans.update', $loan) : route('asset-loans.store') }}">
            @csrf
            @if ($loan->exists)
                @method('put')
            @endif

            <div class="card bg-surface border rounded-4 mb-3">
                <div class="card-body row g-3">
                    @php($selected = old('vehicle_id', $loan->vehicle_id))
                    @php($type = old('vehicle_type', $vehicles->firstWhere('id', $selected)?->category?->value))
                    <div class="col-12 col-lg-6">
                        <label class="form-label" for="vehicle_type">@lang('Vehicle type')</label>
                        <select class="form-select" id="vehicle_type" data-filters="vehicle_id">
                            <option value="">@lang('All')</option>
                            @foreach (\App\Enums\AssetCategoryEnum::options() + ['UNSET' => __('Uncategorized')] as $value => $text)
                                <option value="{{ $value }}" @selected($type === $value)>{{ $text }}</option>
                            @endforeach
                        </select>
                    </div>
                    <div class="col-12 col-lg-6">
                        <label class="form-label" for="vehicle_id">@lang('Vehicle')</label>
                        <select class="form-select @error('vehicle_id') is-invalid @enderror" id="vehicle_id" name="vehicle_id" required>
                            <option value="">@lang('Select...')</option>
                            @foreach ($vehicles as $vehicle)
                                <option value="{{ $vehicle->id }}" data-group="{{ $vehicle->category?->value ?? 'UNSET' }}" @selected($selected == $vehicle->id)>{{ $vehicle->plate }} · {{ $vehicle->ownership->label() }}</option>
                            @endforeach
                        </select>
                        @error('vehicle_id')<div class="invalid-feedback">{{ $message }}</div>@enderror
                    </div>

                    <div class="col-12 col-lg-6">
                        <label class="form-label" for="loan_type_id">@lang('Loan type')</label>
                        <select class="form-select @error('loan_type_id') is-invalid @enderror" id="loan_type_id" name="loan_type_id" data-reveals="rental-box" required>
                            <option value="">@lang('Select...')</option>
                            @foreach ($loanTypes as $type)
                                <option value="{{ $type->id }}" @selected(old('loan_type_id', $loan->loan_type_id) == $type->id) @if ($type->is_rental) data-reveal @endif>{{ $type->name }}</option>
                            @endforeach
                        </select>
                        @error('loan_type_id')<div class="invalid-feedback">{{ $message }}</div>@enderror
                    </div>

                    <div class="col-12 col-lg-6 d-none" id="rental-box">
                        <label class="form-label" for="rental_amount">@lang('Rental amount') ({{ \App\Models\SystemSetting::currencySymbol() }})</label>
                        <input type="number" inputmode="decimal" step="0.01" min="0" class="form-control @error('rental_amount') is-invalid @enderror" id="rental_amount" name="rental_amount" value="{{ old('rental_amount', $loan->rental_amount) }}">
                        @error('rental_amount')<div class="invalid-feedback">{{ $message }}</div>@enderror
                    </div>
                    <div class="col-12 col-lg-6">
                        <label class="form-label" for="departure_condition">@lang('Condition at departure')</label>
                        <select class="form-select @error('departure_condition') is-invalid @enderror" id="departure_condition" name="departure_condition" required>
                            <option value="">@lang('Select...')</option>
                            @foreach (\App\Enums\LoanConditionEnum::cases() as $condition)
                                <option value="{{ $condition->value }}" @selected(old('departure_condition', $loan->departure_condition?->value) === $condition->value)>{{ $condition->label() }}</option>
                            @endforeach
                        </select>
                        @error('departure_condition')<div class="invalid-feedback">{{ $message }}</div>@enderror
                    </div>
                    <div class="col-12 col-lg-6">
                        <label class="form-label" for="departure_notes">@lang('Condition notes')</label>
                        <input type="text" class="form-control @error('departure_notes') is-invalid @enderror" id="departure_notes" name="departure_notes" maxlength="500" value="{{ old('departure_notes', $loan->departure_notes) }}" placeholder="@lang('Scratches, missing items, fuel level...')">
                        @error('departure_notes')<div class="invalid-feedback">{{ $message }}</div>@enderror
                    </div>

                    @foreach ([
                        ['borrower_name', __('Borrower'), 'text', true, 150],
                        ['borrower_document', __('Document'), 'text', false, 30],
                        ['borrower_phone', __('Phone'), 'tel', false, 30],
                        ['receiving_company', __('Receiving company'), 'text', false, 150],
                        ['out_at', __('Departure date and time'), 'datetime-local', true, null],
                        ['expected_return_on', __('Expected return'), 'date', true, null],
                        ['location', __('Current location'), 'text', true, 300],
                    ] as [$name, $label, $type, $required, $max])
                        <div class="col-12 col-lg-6">
                            <label class="form-label" for="{{ $name }}">{{ $label }}</label>
                            <input type="{{ $type }}" class="form-control @error($name) is-invalid @enderror" id="{{ $name }}" name="{{ $name }}"
                                value="{{ old($name, match ($type) { 'date' => $loan->{$name}?->format('Y-m-d'), 'datetime-local' => $loan->{$name}?->timezone('America/Bogota')->format('Y-m-d\TH:i'), default => $loan->{$name} }) }}"
                                @if ($max) maxlength="{{ $max }}" @endif @required($required)>
                        </div>
                    @endforeach
                </div>
            </div>

            @unless ($loan->exists)
                <div class="card bg-surface border rounded-4 mb-3">
                    <div class="card-body">
                        <h2 class="h6 fw-semibold">@lang('Condition of the parts')</h2>
                        @foreach ($checklistItems as $item)
                            <div class="row g-2 align-items-end mb-2">
                                <div class="col-12 col-md-4 fw-medium">{{ $item->name }}</div>
                                <div class="col-12 col-sm-5 col-md-3">
                                    <label class="visually-hidden" for="check-{{ $item->id }}">{{ $item->name }}</label>
                                    <select class="form-select" id="check-{{ $item->id }}" name="checklist[{{ $item->id }}][condition]" required>
                                        @foreach (\App\Enums\LoanConditionEnum::cases() as $condition)
                                            <option value="{{ $condition->value }}" @selected(old("checklist.{$item->id}.condition", 'GOOD') === $condition->value)>{{ $condition->label() }}</option>
                                        @endforeach
                                    </select>
                                </div>
                                <div class="col-12 col-sm-7 col-md-5">
                                    <input type="text" class="form-control" name="checklist[{{ $item->id }}][notes]" maxlength="300" placeholder="@lang('Notes')" aria-label="@lang('Notes')" value="{{ old("checklist.{$item->id}.notes") }}">
                                </div>
                            </div>
                        @endforeach
                        @error('checklist')<div class="text-danger small">{{ $message }}</div>@enderror
                    </div>
                </div>

                <div class="card bg-surface border rounded-4 mb-3">
                    <div class="card-body">
                        <h2 class="h6 fw-semibold">@lang('Photos of the equipment at departure')</h2>
                        <p class="small text-body-secondary">@lang('At least 2 photos: bumpers, lights, tires and fenders.')</p>
                        <x-photo-field name="departure_photos[]" multiple required />
                        @error('departure_photos')<div class="text-danger small mt-2">{{ $message }}</div>@enderror
                        @error('departure_photos.*')<div class="text-danger small mt-2">{{ $message }}</div>@enderror
                    </div>
                </div>

                <div class="card bg-surface border rounded-4 mb-3">
                    <div class="card-body">
                        <x-signature-pad name="departure_signature" :label="__('Signature of the person receiving the equipment')" />
                        @error('departure_signature')<div class="text-danger small mt-2">{{ $message }}</div>@enderror
                    </div>
                </div>
            @endunless

            <div class="d-grid d-md-flex justify-content-md-end gap-2">
                <a class="btn btn-link portal-icon-btn" data-modal-close href="{{ route('asset-loans.index') }}">@lang('Back')</a>
                <button type="submit" class="btn btn-primary portal-icon-btn">@lang('Save')</button>
            </div>
        </form>
    </div>
@endsection
