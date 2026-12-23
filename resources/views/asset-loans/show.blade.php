@extends('layouts.home')

@section('contenido')
    <div class="container-fluid px-3 px-lg-4 py-4">
        @include('partials.page-header', ['title' => $loan->vehicle->plate.' · '.$loan->borrower_name, 'backUrl' => route('asset-loans.index'), 'subtitle' => collect([$loan->vehicle->category?->label(), $loan->vehicle->company->name])->filter()->implode(' · ')]
            + ($canManage && ! $loan->returned_on ? ['actionUrl' => route('asset-loans.edit', $loan), 'actionLabel' => __('Edit'), 'actionIcon' => 'fa-pen', 'actionOutline' => true] : []))

        <div class="card bg-surface border rounded-4 mb-3">
            <div class="card-body">
                <div class="mb-3">@include('asset-loans.badge')</div>
                <dl class="row g-3 mb-0">
                    @foreach ([
                        __('Loan type') => $loan->loanType?->name ?? '—',
                    ] + ($loan->rental_amount !== null ? [__('Rental amount') => \App\Models\SystemSetting::money($loan->rental_amount)] : []) + [
                        __('Departure date and time') => $loan->out_at?->timezone('America/Bogota')->format('d/m/Y H:i') ?? $loan->out_on->format('d/m/Y'),
                        __('Receiving company') => $loan->receiving_company ?? '—',
                        __('Ownership') => $loan->vehicle->ownership->label(),
                        __('Days out') => $loan->daysOut(),
                        __('Expected return') => $loan->expected_return_on->format('d/m/Y'),
                        __('Return date') => $loan->returned_on?->format('d/m/Y') ?? '—',
                        __('Current location') => $loan->location,
                        __('Document') => $loan->borrower_document ?? '—',
                        __('Phone') => $loan->borrower_phone ?? '—',
                        __('Registered by') => $loan->registeredBy->name,
                    ] as $label => $value)
                        <div class="col-6 col-md-3">
                            <dt class="small text-body-secondary fw-normal">{{ $label }}</dt>
                            <dd class="fw-medium mb-0 text-break">{{ $value }}</dd>
                        </div>
                    @endforeach
                </dl>
                <div class="mt-3">
                    <div class="small text-body-secondary">@lang('Condition at departure')</div>
                    @if ($loan->departure_condition)
                        <span class="badge rounded-pill bg-{{ $loan->departure_condition->color() }}-subtle text-{{ $loan->departure_condition->color() }}-emphasis">{{ $loan->departure_condition->label() }}</span>
                        @if ($loan->departure_notes)
                            <p class="mb-0 mt-1 text-break">{{ $loan->departure_notes }}</p>
                        @endif
                    @else
                        <span class="fw-medium">—</span>
                    @endif
                </div>
                @if ($loan->returned_on)
                    <div class="mt-3">
                        <div class="small text-body-secondary">@lang('Condition on return')</div>
                        @if ($loan->return_condition)
                            <span class="badge rounded-pill bg-{{ $loan->return_condition->color() }}-subtle text-{{ $loan->return_condition->color() }}-emphasis">{{ $loan->return_condition->label() }}</span>
                            @if ($loan->return_notes)
                                <p class="mb-0 mt-1 text-break">{{ $loan->return_notes }}</p>
                            @endif
                            @if ($loan->departure_condition && $loan->return_condition->isWorseThan($loan->departure_condition))
                                <div class="alert alert-warning small mt-2 mb-0"><i class="fa-solid fa-triangle-exclamation me-1"></i>@lang('The equipment came back in worse condition than it left.')</div>
                            @endif
                            @if ($loan->return_condition === \App\Enums\LoanConditionEnum::Damaged)
                                <div class="form-text">@lang('The equipment was marked as inoperative.')</div>
                                @if ($canManage)
                                    <form class="mt-3" method="post" action="{{ route('asset-loans.damage', $loan) }}">
                                        @csrf
                                        @method('put')
                                        <label class="form-label" for="damage_amount">@lang('Damage amount') ({{ \App\Models\SystemSetting::currencySymbol() }})</label>
                                        <div class="input-group">
                                            <input type="number" inputmode="decimal" step="0.01" min="0" class="form-control @error('damage_amount') is-invalid @enderror" id="damage_amount" name="damage_amount" value="{{ old('damage_amount', $loan->damage_amount) }}">
                                            <button type="submit" class="btn btn-outline-primary portal-icon-btn"><i class="fa-solid fa-floppy-disk me-1"></i>@lang('Save')</button>
                                        </div>
                                        <div class="form-text">@lang('It can be set or changed at any time; it adds to the finance report.')</div>
                                    </form>
                                @elseif ($loan->damage_amount !== null)
                                    <div class="mt-2"><span class="small text-body-secondary">@lang('Damage amount')</span> <strong>{{ \App\Models\SystemSetting::money($loan->damage_amount) }}</strong></div>
                                @endif
                            @endif
                        @else
                            <span class="fw-medium">—</span>
                        @endif
                    </div>
                @endif
            </div>
        </div>

        @include('asset-loans.comparison')

        @if ($canManage && ! $loan->returned_on)
            <form class="card bg-surface border rounded-4 mb-3" method="post" enctype="multipart/form-data" action="{{ route('asset-loans.return', $loan) }}">
                @csrf
                <div class="card-body">
                    <div class="row g-3">
                        <div class="col-12 col-md-4">
                            <label class="form-label" for="returned_on">@lang('Return date')</label>
                            <input type="date" class="form-control @error('returned_on') is-invalid @enderror" id="returned_on" name="returned_on" value="{{ old('returned_on', today()->toDateString()) }}" min="{{ $loan->out_on->toDateString() }}" max="{{ today()->toDateString() }}" required>
                        </div>
                        <div class="col-12 col-md-4">
                            <label class="form-label" for="return_condition">@lang('Condition on return')</label>
                            <select class="form-select @error('return_condition') is-invalid @enderror" id="return_condition" name="return_condition" data-reveals="damage-box" required>
                                <option value="">@lang('Select...')</option>
                                @foreach (\App\Enums\LoanConditionEnum::cases() as $condition)
                                    <option value="{{ $condition->value }}" @selected(old('return_condition') === $condition->value) @if ($condition === \App\Enums\LoanConditionEnum::Damaged) data-reveal @endif>{{ $condition->label() }}</option>
                                @endforeach
                            </select>
                        </div>
                        <div class="col-12 col-md-4">
                            <label class="form-label" for="return_notes">@lang('Condition notes')</label>
                            <input type="text" class="form-control" id="return_notes" name="return_notes" maxlength="500" value="{{ old('return_notes') }}">
                        </div>
                        <div class="col-12 col-md-4 d-none" id="damage-box">
                            <label class="form-label" for="return_damage_amount">@lang('Damage amount') ({{ \App\Models\SystemSetting::currencySymbol() }})</label>
                            <input type="number" inputmode="decimal" step="0.01" min="0" class="form-control" id="return_damage_amount" name="damage_amount" value="{{ old('damage_amount') }}">
                            <div class="form-text">@lang('Optional: you can add it later.')</div>
                        </div>
                        <div class="col-12">
                            <div class="form-label">@lang('Photos of the equipment on return')@if ($loan->photos_required) <span class="text-body-secondary">(@lang('at least 2'))</span>@endif</div>
                            <x-photo-field name="return_photos[]" multiple :required="$loan->photos_required" />
                            @error('return_photos')<div class="text-danger small mt-2">{{ $message }}</div>@enderror
                            @error('return_photos.*')<div class="text-danger small mt-2">{{ $message }}</div>@enderror
                        </div>
                        <div class="col-12 d-grid d-md-flex justify-content-md-end">
                            <button type="submit" class="btn btn-primary portal-icon-btn"><i class="fa-solid fa-right-to-bracket me-1"></i>@lang('Register return')</button>
                        </div>
                    </div>
                </div>
            </form>
        @endif

        <h2 class="h6 fw-semibold">@lang('Follow-up notes')</h2>
        @if ($canManage)
            <form class="card bg-surface border rounded-4 mb-3" method="post" action="{{ route('asset-loans.notes', $loan) }}">
                @csrf
                <div class="card-body row g-2">
                    <div class="col-12">
                        <label class="form-label" for="note">@lang('Follow-up note')</label>
                        <textarea class="form-control" id="note" name="note" rows="2" maxlength="500" required>{{ old('note') }}</textarea>
                    </div>
                    @unless ($loan->returned_on)
                        <div class="col-12">
                            <label class="form-label" for="location">@lang('New location (optional)')</label>
                            <input type="text" class="form-control" id="location" name="location" maxlength="300" value="{{ old('location') }}">
                        </div>
                    @endunless
                    <div class="col-12 d-grid d-md-flex justify-content-md-end">
                        <button type="submit" class="btn btn-outline-primary portal-icon-btn">@lang('Add')</button>
                    </div>
                </div>
            </form>
        @endif

        @if ($loan->notes->isEmpty())
            <p class="text-body-secondary">@lang('No records found.')</p>
        @else
            <ul class="list-group">
                @foreach ($loan->notes as $note)
                    <li class="list-group-item bg-surface">
                        <div class="text-break">{{ $note->note }}</div>
                        <div class="small text-body-secondary">{{ $note->date->timezone('America/Bogota')->format('d/m/Y H:i') }} · {{ $note->user->name }} @if ($note->location) · <i class="fa-solid fa-location-dot"></i> {{ $note->location }} @endif</div>
                    </li>
                @endforeach
            </ul>
        @endif
    </div>
@endsection
