@extends(request()->hasHeader('X-Modal') ? 'layouts.modal' : 'layouts.home')

@section('contenido')
    <div class="container-fluid px-3 px-lg-4 pb-4 {{ request()->hasHeader('X-Modal') ? '' : 'pt-4' }}">
        @include('partials.page-header', ['backUrl' => route("{$section->value}.index"), 'title' => $section->label() . ' · ' . ($record->exists ? __('Edit') : __('New')), 'subtitle' => $subtitle ?? null])

        <form method="post" action="{{ $record->exists ? route("{$section->value}.update", $record->getRouteKey()) : route("{$section->value}.store") }}">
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
                                $field['type'] === 'password' => null,
                                $value instanceof \BackedEnum => $value->value,
                                $value instanceof \DateTimeInterface => $value->format('Y-m-d'),
                                default => $value,
                            };
                        @endphp
                        {{-- Las coordenadas se fijan en el mapa; viajan ocultas con el formulario. --}}
                        @if ($section === \App\Enums\PortalSectionEnum::Workshops && in_array($name, ['latitude', 'longitude']))
                            <input type="hidden" id="{{ $name }}" name="{{ $name }}" value="{{ $value }}">
                            @continue
                        @endif
                        @php($showIf = $field['showIf'] ?? null)
                        <div @class(['col-12 col-lg-6', 'd-none' => $showIf && old($showIf[0], $record->{$showIf[0]}?->value) !== $showIf[1]])
                            @if ($showIf) data-show-if="{{ $showIf[0] }}" data-show-value="{{ $showIf[1] }}" @endif>
                            @if ($field['type'] === 'checkbox')
                                <span class="form-label d-block">{{ $field['label'] }}</span>
                                <label class="form-control portal-switch form-switch" for="{{ $name }}">
                                    <span class="portal-switch-text" data-on="@lang('Yes')" data-off="@lang('No')"></span>
                                    <input type="checkbox" class="form-check-input" role="switch" id="{{ $name }}" name="{{ $name }}" value="1" @checked($value)>
                                </label>
                            @else
                                <label class="form-label" for="{{ $name }}">{{ $field['label'] }}@if ($field['type'] === 'money') ({{ \App\Models\SystemSetting::currencySymbol() }})@endif</label>
                                @if ($field['type'] === 'multiple')
                                    <div data-multi data-name="{{ $name }}" data-remove="@lang('Remove')">
                                        <input type="search" class="form-control @error($name) is-invalid @enderror" id="{{ $name }}" placeholder="@lang('Search and select')" aria-label="{{ $field['label'] }}" autocomplete="off" data-multi-search>
                                        <div class="list-group overflow-auto portal-check-list border mt-1 d-none" data-multi-options>
                                            @forelse ($field['options'] as $id => $text)
                                                <button type="button" class="list-group-item list-group-item-action bg-surface portal-icon-btn text-start {{ in_array($id, (array) $value) ? 'd-none' : '' }}" data-multi-option data-value="{{ $id }}">{{ $text }}</button>
                                            @empty
                                                <span class="list-group-item bg-surface text-body-secondary">@lang('No records found.')</span>
                                            @endforelse
                                        </div>
                                        <div class="d-flex flex-wrap gap-2 mt-2" data-multi-chips>
                                            @foreach ($field['options'] as $id => $text)
                                                @if (in_array($id, (array) $value))
                                                    <span class="badge rounded-pill bg-info-subtle text-info-emphasis fw-normal small d-inline-flex align-items-center ps-2 portal-chip" data-multi-chip data-value="{{ $id }}">
                                                        {{ $text }}
                                                        <input type="hidden" name="{{ $name }}[]" value="{{ $id }}">
                                                        <button type="button" class="btn border-0 text-reset portal-chip-remove" aria-label="@lang('Remove') {{ $text }}" data-multi-remove><i class="fa-solid fa-xmark"></i></button>
                                                    </span>
                                                @endif
                                            @endforeach
                                        </div>
                                    </div>
                                @elseif ($field['type'] === 'select')
                                    <select class="form-select @error($name) is-invalid @enderror" id="{{ $name }}" name="{{ $name }}">
                                        @foreach ($field['options'] as $id => $text)
                                            <option value="{{ $id }}" @selected(in_array($id, (array) $value))>{{ $text }}</option>
                                        @endforeach
                                    </select>
                                @elseif ($field['type'] === 'color')
                                    <div class="d-flex align-items-center gap-3" data-color-field>
                                        <x-fleet-icon size="lg" :category="$record->category" :color="$value" data-color-preview/>
                                        <input type="hidden" id="{{ $name }}" name="{{ $name }}" value="{{ $value }}" data-color-value>
                                        <input type="color" class="form-control form-control-color" value="{{ $value ?: '#000000' }}" aria-label="{{ $field['label'] }}" data-color-input>
                                        <button type="button" class="btn btn-outline-primary portal-icon-btn" data-color-reset><i class="fa-solid fa-rotate-left me-1"></i>@lang('Use default')</button>
                                    </div>
                                @elseif ($field['type'] === 'textarea')
                                    <textarea class="form-control @error($name) is-invalid @enderror" id="{{ $name }}" name="{{ $name }}" rows="4">{{ $value }}</textarea>
                                @else
                                    <input class="form-control @error($name) is-invalid @enderror" id="{{ $name }}" name="{{ $name }}" value="{{ $value }}"
                                        @if ($field['type'] === 'integer') type="number" inputmode="numeric" min="0" step="1"
                                        @elseif ($field['type'] === 'decimal') type="number" inputmode="decimal" step="0.000001"
                                        @elseif ($field['type'] === 'money') type="number" inputmode="decimal" step="0.01" min="0"
                                        @elseif ($field['type'] === 'date') type="date"
                                        @elseif ($field['type'] === 'email') type="email" inputmode="email" autocomplete="off"
                                        @elseif ($field['type'] === 'password') type="password" autocomplete="new-password"
                                        @else type="text" @endif>
                                @endif
                            @endif
                            @if ($field['hint'] ?? null)
                                <div class="form-text">{{ $field['hint'] }}</div>
                            @endif
                        </div>
                    @endforeach

                    @if ($section === \App\Enums\PortalSectionEnum::Workshops)
                        <div class="col-12">
                            @include('catalogs.geofence')
                        </div>
                    @endif
                </div>
            </div>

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
