@extends(request()->hasHeader('X-Modal') ? 'layouts.modal' : 'layouts.home')

@section('contenido')
    <div class="container-fluid px-3 px-lg-4 pb-4 {{ request()->hasHeader('X-Modal') ? '' : 'pt-4' }}">
        @include('partials.page-header', ['title' => $section->label() . ' · ' . ($record->exists ? __('Edit') : __('New'))])

        <form method="post" action="{{ $record->exists ? route("{$section->value}.update", $record->id) : route("{$section->value}.store") }}">
            @csrf
            @if ($record->exists)
                @method('put')
            @endif

            <div class="card bg-surface border rounded-4 mb-3">
                <div class="card-body row g-3">
                    @foreach (collect($fields)->where('type', '!=', 'rows') as $name => $field)
                        @php
                            $value = old($name, $field['type'] === 'multiple' ? ($record->exists ? $record->{$name}->modelKeys() : []) : ($record->{$name} ?? ($name === 'active' && ! $record->exists)));
                            $value = match (true) {
                                $value instanceof \BackedEnum => $value->value,
                                $value instanceof \DateTimeInterface => $value->format('Y-m-d'),
                                default => $value,
                            };
                        @endphp
                        <div class="col-12 col-lg-6">
                            @if ($field['type'] === 'checkbox')
                                <div class="form-check form-switch portal-icon-btn d-flex align-items-center gap-2">
                                    <input type="checkbox" class="form-check-input" id="{{ $name }}" name="{{ $name }}" value="1" @checked($value)>
                                    <label class="form-check-label" for="{{ $name }}">{{ $field['label'] }}</label>
                                </div>
                            @else
                                <label class="form-label" for="{{ $name }}">{{ $field['label'] }}</label>
                                @if ($field['type'] === 'multiple')
                                    <div data-check-list>
                                        @if (count($field['options']) > 8)
                                            <input type="search" class="form-control mb-1" placeholder="@lang('Search')" aria-label="@lang('Search')" data-check-search>
                                        @endif
                                        <div class="list-group overflow-auto portal-check-list border @error($name) border-danger @enderror" id="{{ $name }}">
                                            @forelse ($field['options'] as $id => $text)
                                                <label class="list-group-item bg-surface d-flex align-items-center gap-2 portal-icon-btn">
                                                    <input type="checkbox" class="form-check-input m-0" name="{{ $name }}[]" value="{{ $id }}" @checked(in_array($id, (array) $value))>
                                                    <span>{{ $text }}</span>
                                                </label>
                                            @empty
                                                <span class="list-group-item bg-surface text-body-secondary">@lang('No records found.')</span>
                                            @endforelse
                                        </div>
                                    </div>
                                @elseif ($field['type'] === 'select')
                                    <select class="form-select @error($name) is-invalid @enderror" id="{{ $name }}" name="{{ $name }}">
                                        @foreach ($field['options'] as $id => $text)
                                            <option value="{{ $id }}" @selected(in_array($id, (array) $value))>{{ $text }}</option>
                                        @endforeach
                                    </select>
                                @else
                                    <input class="form-control @error($name) is-invalid @enderror" id="{{ $name }}" name="{{ $name }}" value="{{ $value }}"
                                        @if ($field['type'] === 'integer') type="number" inputmode="numeric" min="0" step="1"
                                        @elseif ($field['type'] === 'decimal') type="number" inputmode="decimal" step="0.000001"
                                        @elseif ($field['type'] === 'money') type="number" inputmode="decimal" step="0.01" min="0"
                                        @elseif ($field['type'] === 'date') type="date"
                                        @else type="text" @endif>
                                @endif
                            @endif
                        </div>
                    @endforeach
                </div>
            </div>

            @if ($section === \App\Enums\PortalSectionEnum::Workshops)
                @include('catalogs.geofence')
            @endif

            @if ($section === \App\Enums\PortalSectionEnum::Checklists)
                <h2 class="h6 fw-semibold">@lang('Checklist points')</h2>
                <div data-rows>
                    @foreach (old('points', $record->exists ? $record->templateItems->sortBy('sort_order')->map->only(['id', 'description', 'required'])->values()->all() : [['required' => true]]) as $index => $point)
                        @include('catalogs.point', ['index' => $index, 'point' => $point])
                    @endforeach
                </div>
                <template data-row-template>
                    @include('catalogs.point', ['index' => '__INDEX__', 'point' => ['required' => true]])
                </template>
                <button type="button" class="btn btn-outline-primary portal-icon-btn mb-3" data-row-add>
                    <i class="fa-solid fa-plus me-1"></i>@lang('Add line')
                </button>
            @endif

            <div class="d-grid d-md-flex justify-content-md-end gap-2">
                <a class="btn btn-link portal-icon-btn" data-modal-close href="{{ route("{$section->value}.index") }}">@lang('Back')</a>
                <button type="submit" class="btn btn-primary portal-icon-btn">@lang('Save')</button>
            </div>
        </form>
    </div>
@endsection
