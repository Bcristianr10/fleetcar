@extends(request()->hasHeader('X-Modal') ? 'layouts.modal' : 'layouts.home')

@section('contenido')
    <div class="container-fluid px-3 px-lg-4 pb-4 {{ request()->hasHeader('X-Modal') ? '' : 'pt-4' }}">
        @include('partials.page-header', ['backUrl' => route('maintenance.plans'), 'title' => $plan->exists ? __('Edit plan') : __('New plan')])

        <form method="post" action="{{ $plan->exists ? route('maintenance.update', $plan) : route('maintenance.store') }}">
            @csrf
            @if ($plan->exists)
                @method('put')
            @endif

            <div class="card bg-surface border rounded-4 mb-3">
                <div class="card-body row g-3">
                    @foreach (['vehicle_id' => [__('Vehicle'), $vehicles], 'job_type_id' => [__('Job'), $jobTypes]] as $name => [$label, $options])
                        <div class="col-12 col-lg-6">
                            <label class="form-label" for="{{ $name }}">{{ $label }}</label>
                            <select class="form-select @error($name) is-invalid @enderror" id="{{ $name }}" name="{{ $name }}" required>
                                <option value="">@lang('Select...')</option>
                                @foreach ($options as $id => $text)
                                    <option value="{{ $id }}" @selected(old($name, $plan->{$name}) == $id)>{{ $text }}</option>
                                @endforeach
                            </select>
                        </div>
                    @endforeach

                    @foreach ([
                        ['interval_days', __('Every (days)'), 'number'],
                        ['interval_meter', __('Every (km or hours)'), 'number'],
                        ['last_done_on', __('Last done on'), 'date'],
                        ['last_done_meter', __('Last done at (km or hours)'), 'number'],
                    ] as [$name, $label, $type])
                        <div class="col-12 col-lg-6">
                            <label class="form-label" for="{{ $name }}">{{ $label }}</label>
                            <input type="{{ $type }}" class="form-control @error($name) is-invalid @enderror" id="{{ $name }}" name="{{ $name }}"
                                value="{{ old($name, $type === 'date' ? $plan->{$name}?->format('Y-m-d') : $plan->{$name}) }}"
                                @if ($type === 'number') inputmode="numeric" min="0" step="1" @else max="{{ today()->toDateString() }}" @endif>
                        </div>
                    @endforeach

                    <div class="col-12 col-lg-6">
                        <span class="form-label d-block">@lang('Active')</span>
                        <label class="form-control portal-switch form-switch" for="active">
                            <span class="portal-switch-text" data-on="@lang('Yes')" data-off="@lang('No')"></span>
                            <input type="checkbox" class="form-check-input" role="switch" id="active" name="active" value="1" @checked(old('active', $plan->active))>
                        </label>
                    </div>
                    <div class="col-12 form-text">@lang('Fill in days, usage or both. Whatever comes first sets the date.')</div>
                </div>
            </div>

            <div class="d-grid d-md-flex justify-content-md-end gap-2">
                <a class="btn btn-link portal-icon-btn" data-modal-close href="{{ route('maintenance.plans') }}">@lang('Back')</a>
                <button type="submit" class="btn btn-primary portal-icon-btn">@lang('Save')</button>
            </div>
        </form>
    </div>
@endsection
