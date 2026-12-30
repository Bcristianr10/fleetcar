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
                    @php($inherited = $plan->template_id !== null)
                    <div class="col-12 col-lg-6">
                        <label class="form-label" for="target">@lang('Applies to')</label>
                        <select class="form-select @error('target') is-invalid @enderror" id="target" name="target" required @disabled($plan->exists)>
                            <option value="">@lang('Select...')</option>
                            <optgroup label="@lang('Whole category')">
                                @foreach ($categories as $value => $text)
                                    <option value="category:{{ $value }}" @selected(old('target', $plan->exists ? ($plan->vehicle_id ? 'vehicle:'.$plan->vehicle_id : 'category:'.$plan->category?->value) : null) === 'category:'.$value)>{{ $text }}</option>
                                @endforeach
                            </optgroup>
                            <optgroup label="@lang('One equipment')">
                                @foreach ($vehicles as $id => $text)
                                    <option value="vehicle:{{ $id }}" @selected(old('target', $plan->exists && $plan->vehicle_id ? 'vehicle:'.$plan->vehicle_id : null) === 'vehicle:'.$id)>{{ $text }}</option>
                                @endforeach
                            </optgroup>
                        </select>
                        @error('target')<div class="invalid-feedback">{{ $message }}</div>@enderror
                    </div>
                    <div class="col-12 col-lg-6">
                        <label class="form-label" for="job_type_id">@lang('Job')</label>
                        <select class="form-select @error('job_type_id') is-invalid @enderror" id="job_type_id" name="job_type_id" required @disabled($plan->exists)>
                            <option value="">@lang('Select...')</option>
                            @foreach ($jobTypes as $id => $text)
                                <option value="{{ $id }}" @selected(old('job_type_id', $plan->job_type_id) == $id)>{{ $text }}</option>
                            @endforeach
                        </select>
                        @error('job_type_id')<div class="invalid-feedback">{{ $message }}</div>@enderror
                    </div>
                    @if ($inherited)
                        <div class="col-12"><div class="alert alert-info mb-0 small">@lang('This plan follows its category. To change the frequency, edit the category plan, or create a plan for this equipment alone.')</div></div>
                    @endif
                    @foreach ([
                        ['interval_days', __('Every (days)'), 'number'],
                        ['interval_meter', __('Every (km or hours)'), 'number'],
                        ['interval_hours', __('Every (engine hours)'), 'number'],
                        ['last_done_on', __('Last done on'), 'date'],
                        ['last_done_meter', __('Last done at (km or hours)'), 'number'],
                        ['last_done_hours', __('Last done at (engine hours)'), 'number'],
                        ['warn_days', __('Warn days before'), 'number'],
                        ['warn_hours', __('Warn hours before'), 'number'],
                        ['warn_km', __('Warn km before'), 'number'],
                    ] as [$name, $label, $type])
                        @continue($plan->exists && $plan->isTemplate() && in_array($name, ['last_done_on', 'last_done_meter', 'last_done_hours'], true))
                        @continue($inherited && str_starts_with($name, 'warn'))
                        <div class="col-12 col-lg-6">
                            <label class="form-label" for="{{ $name }}">{{ $label }}</label>
                            <input type="{{ $type }}" class="form-control @error($name) is-invalid @enderror" id="{{ $name }}" name="{{ $name }}"
                                value="{{ old($name, $type === 'date' ? $plan->{$name}?->format('Y-m-d') : $plan->{$name}) }}"
                                @if ($type === 'number') inputmode="numeric" min="0" step="{{ $name === 'last_done_hours' ? '0.1' : '1' }}" @else max="{{ today()->toDateString() }}" @endif
                                @disabled($inherited && str_starts_with($name, 'interval'))>
                        </div>
                    @endforeach

                    <div class="col-12 col-lg-6">
                        <span class="form-label d-block">@lang('Active')</span>
                        <label class="form-control portal-switch form-switch" for="active">
                            <span class="portal-switch-text" data-on="@lang('Yes')" data-off="@lang('No')"></span>
                            <input type="checkbox" class="form-check-input" role="switch" id="active" name="active" value="1" @checked(old('active', $plan->active))>
                        </label>
                    </div>
                    <div class="col-12 form-text">@if (\App\Actions\MaintenanceSchedule::usesMeter())@lang('Fill in days, usage or both. Whatever comes first sets the date.')@else@lang('For now the date is calculated by days only; the usage interval is kept but not applied.')@endif @lang('A plan for one equipment replaces the category plan for the same job. A category plan applies to every equipment of that category.')</div>
                </div>
            </div>

            <div class="d-grid d-md-flex justify-content-md-end gap-2">
                <a class="btn btn-link portal-icon-btn" data-modal-close href="{{ route('maintenance.plans') }}">@lang('Back')</a>
                <button type="submit" class="btn btn-primary portal-icon-btn">@lang('Save')</button>
            </div>
        </form>
    </div>
@endsection
