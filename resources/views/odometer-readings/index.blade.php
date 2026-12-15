@extends('layouts.home')

@section('contenido')
    <div class="container-fluid px-3 px-lg-4 py-4">
        @include('partials.page-header', ['title' => __('Odometer readings'), 'subtitle' => __('Unusual mileage waiting for your decision.')])
        @include('partials.decision-help', [
            'why' => __('The reading is lower than the current mileage, or the increase exceeds the daily limit.'),
            'approve' => __('The vehicle takes this mileage and the part replacement dates are recalculated.'),
            'reject' => __('The vehicle keeps its current mileage and the mechanic is notified of your reason.'),
        ])

        @if ($readings->isEmpty())
            @include('partials.empty')
        @else
            <div class="card bg-surface border rounded-4">
                <div class="card-body table-responsive p-3">
                    <table class="table table-hover align-middle w-100" data-datatable>
                        <thead>
                            <tr>
                                <th>@lang('Vehicle')</th>
                                <th class="text-end">@lang('Mileage')</th>
                                <th class="d-none d-md-table-cell">@lang('Justification')</th>
                                <th class="d-none d-md-table-cell">@lang('Mechanics')</th>
                                <th class="d-none d-lg-table-cell">@lang('Date')</th>
                                <th class="text-end no-sort">@lang('Actions')</th>
                            </tr>
                        </thead>
                        <tbody>
                            @foreach ($readings as $reading)
                                <tr>
                                    <td><div class="d-flex align-items-center gap-2"><x-fleet-icon size="sm" :vehicle="$reading->vehicle"/>{{ $reading->vehicle->plate }}</div></td>
                                    <td class="text-end" data-order="{{ $reading->km }}">
                                        {{ $reading->vehicle->formatMeter($reading->km) }}
                                        <div class="small text-body-secondary">@lang('Current: :km', ['km' => $reading->vehicle->formatMeter()])</div>
                                        <div class="small text-warning-emphasis"><i class="fa-solid fa-triangle-exclamation me-1"></i>{{ $reasons[$reading->id] }}</div>
                                        <div class="small text-body-secondary d-md-none">{{ $reading->justification }}</div>
                                    </td>
                                    <td class="d-none d-md-table-cell">{{ $reading->justification }}</td>
                                    <td class="d-none d-md-table-cell">{{ $reading->user->name }}</td>
                                    <td class="d-none d-lg-table-cell" data-order="{{ $reading->date->timestamp }}">{{ $reading->date->timezone('America/Bogota')->format('d/m/Y H:i') }}</td>
                                    <td class="text-end">
                                        <div class="d-inline-flex gap-1">
                                            @if ($reading->photo_url)
                                                <a href="{{ route('odometer-readings.photo', $reading) }}" target="_blank" class="btn btn-sm portal-action portal-action-primary" aria-label="@lang('Photo')" title="@lang('Photo')">
                                                    <i class="fa-solid fa-image"></i>
                                                </a>
                                            @endif
                                            @foreach (['approve' => [__('Approve'), 'fa-check', 'primary'], 'reject' => [__('Reject'), 'fa-xmark', 'danger']] as $action => [$label, $icon, $color])
                                                <form method="post" action="{{ route("odometer-readings.{$action}", $reading) }}" data-confirm="{{ $label }}: {{ $reading->vehicle->plate }} ({{ number_format($reading->km) }} km)" data-confirm-button="{{ $label }}" @if ($action === 'reject') data-confirm-reason @endif>
                                                    @csrf
                                                    <button type="submit" class="btn btn-sm portal-action portal-action-{{ $color }}" aria-label="{{ $label }}" title="{{ $label }}">
                                                        <i class="fa-solid {{ $icon }}"></i>
                                                    </button>
                                                </form>
                                            @endforeach
                                        </div>
                                    </td>
                                </tr>
                            @endforeach
                        </tbody>
                    </table>
                </div>
            </div>
        @endif
    </div>
@endsection
