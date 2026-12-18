@extends(request()->hasHeader('X-Modal') ? 'layouts.modal' : 'layouts.home')

@section('contenido')
    <div class="container-fluid px-3 px-lg-4 py-4">
        @include('partials.page-header', ['title' => __('Register past service'), 'subtitle' => __('It is saved as closed. Stock is not changed and no overdue alerts are sent.'), 'backUrl' => route('service-orders.index')])

        <form method="post" action="{{ route('service-orders.past.store') }}">
            @csrf
            <div class="card bg-surface border rounded-4 mb-3">
                <div class="card-body row g-3">
                    <div class="col-12 col-lg-6">
                        <label class="form-label" for="vehicle_id">@lang('Vehicle')</label>
                        <select class="form-select @error('vehicle_id') is-invalid @enderror" id="vehicle_id" name="vehicle_id" required>
                            <option value="">@lang('Select...')</option>
                            @foreach ($vehicles as $vehicle)
                                <option value="{{ $vehicle->id }}" @selected(old('vehicle_id') == $vehicle->id)>{{ $vehicle->plate }} · {{ $vehicle->company->name }}</option>
                            @endforeach
                        </select>
                        @error('vehicle_id')<div class="invalid-feedback">{{ $message }}</div>@enderror
                    </div>
                    @foreach (['workshop_id' => [__('Workshop'), $workshops], 'mechanic_id' => [__('Mechanic'), $mechanics], 'type' => [__('Type'), collect(\App\Enums\ServiceRequestTypeEnum::cases())->reject->isLink()->mapWithKeys(fn ($type) => [$type->value => $type->label()])]] as $name => [$label, $options])
                        <div class="col-12 col-lg-6">
                            <label class="form-label" for="{{ $name }}">{{ $label }}</label>
                            <select class="form-select @error($name) is-invalid @enderror" id="{{ $name }}" name="{{ $name }}" required>
                                @foreach ($options as $id => $text)
                                    <option value="{{ $id }}" @selected(old($name) == $id)>{{ $text }}</option>
                                @endforeach
                            </select>
                            @error($name)<div class="invalid-feedback">{{ $message }}</div>@enderror
                        </div>
                    @endforeach
                    @foreach ([
                        'date' => [__('Date'), 'type="date" required max="'.today()->subDay()->toDateString().'"'],
                        'km' => [__('Meter reading'), 'type="number" inputmode="numeric" min="0"'],
                        'net_minutes' => [__('Minutes worked'), 'type="number" inputmode="numeric" min="0"'],
                        'other_cost' => [__('Materials and other costs'), 'type="number" inputmode="decimal" min="0" step="0.01"'],
                    ] as $name => [$label, $attributes])
                        <div class="col-12 col-lg-6">
                            <label class="form-label" for="{{ $name }}">{{ $label }}</label>
                            <input class="form-control @error($name) is-invalid @enderror" id="{{ $name }}" name="{{ $name }}" value="{{ old($name) }}" {!! $attributes !!}>
                            @error($name)<div class="invalid-feedback">{{ $message }}</div>@enderror
                        </div>
                    @endforeach
                    <fieldset class="col-12">
                        <legend class="form-label fs-6">@lang('Job types')</legend>
                        <div class="row g-1 overflow-auto portal-check-list">
                            @foreach ($jobTypes as $id => $name)
                                <div class="col-12 col-lg-6">
                                    <label class="form-check d-flex align-items-center gap-2 portal-icon-btn mb-0">
                                        <input type="checkbox" class="form-check-input mt-0" name="job_type_ids[]" value="{{ $id }}" @checked(in_array($id, old('job_type_ids', [])))>
                                        <span class="form-check-label">{{ $name }}</span>
                                    </label>
                                </div>
                            @endforeach
                        </div>
                        @error('job_type_ids')<div class="text-danger small">{{ $message }}</div>@enderror
                    </fieldset>
                </div>
            </div>
            <div class="d-grid d-lg-flex justify-content-lg-end gap-2">
                <a class="btn btn-outline-secondary portal-icon-btn" href="{{ route('service-orders.index') }}" data-modal-close>@lang('Cancel')</a>
                <button type="submit" class="btn btn-primary portal-icon-btn">@lang('Save')</button>
            </div>
        </form>
    </div>
@endsection
