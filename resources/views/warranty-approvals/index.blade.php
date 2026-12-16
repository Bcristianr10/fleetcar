@extends('layouts.home')

@section('contenido')
    <div class="container-fluid px-3 px-lg-4 py-4">
        @include('partials.page-header', ['title' => __('Work under warranty'), 'subtitle' => __('Requests to repair in-house an equipment with factory warranty.')])
        @include('partials.decision-help', [
            'why' => __('The equipment still has factory warranty, so doing the work in-house needs your approval.'),
            'approve' => __('The mechanic can open one internal service order for that equipment.'),
            'reject' => __('The work goes to the agency and the mechanic is notified of your reason.'),
        ])

        @if ($approvals->isEmpty())
            @include('partials.empty')
        @else
            <div class="card bg-surface border rounded-4">
                <div class="card-body table-responsive p-3">
                    <table class="table table-hover align-middle w-100" data-datatable>
                        <thead>
                            <tr>
                                <th>@lang('Vehicle')</th>
                                <th>@lang('Reason')</th>
                                <th class="d-none d-md-table-cell">@lang('Warranty')</th>
                                <th class="d-none d-md-table-cell">@lang('Mechanics')</th>
                                <th class="text-end no-sort">@lang('Actions')</th>
                            </tr>
                        </thead>
                        <tbody>
                            @foreach ($approvals as $approval)
                                <tr>
                                    <td class="fw-medium"><div class="d-flex align-items-center gap-2"><x-fleet-icon size="sm" :vehicle="$approval->vehicle"/>{{ $approval->vehicle->plate }}</div></td>
                                    <td class="text-break">{{ $approval->reason }}</td>
                                    <td class="d-none d-md-table-cell">{{ collect([$approval->vehicle->warranty_until_date?->format('d/m/Y'), $approval->vehicle->warranty_until_km !== null ? $approval->vehicle->formatMeter($approval->vehicle->warranty_until_km) : null])->filter()->implode(' · ') }}</td>
                                    <td class="d-none d-md-table-cell">{{ $approval->requestedBy->name }}<div class="small text-body-secondary">{{ $approval->requested_at->timezone('America/Bogota')->format('d/m/Y H:i') }}</div></td>
                                    <td class="text-end">
                                        <div class="d-inline-flex gap-1">
                                            @foreach (['approve' => [__('Approve'), 'fa-check', 'primary'], 'reject' => [__('Reject'), 'fa-xmark', 'danger']] as $action => [$label, $icon, $color])
                                                <form method="post" action="{{ route("warranty-approvals.{$action}", $approval) }}" data-confirm="{{ $label }}: {{ $approval->vehicle->plate }}" data-confirm-button="{{ $label }}" @if ($action === 'reject') data-confirm-reason @endif>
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
