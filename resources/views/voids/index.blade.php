@extends('layouts.home')

@section('contenido')
    <div class="container-fluid px-3 px-lg-4 py-4">
        @include('partials.page-header', ['title' => __('Void requests'), 'subtitle' => __('Orders waiting for your decision.')])

        @if ($voids->isEmpty())
            @include('partials.empty')
        @else
            <div class="card bg-surface border rounded-4">
                <div class="card-body table-responsive p-3">
                    <table class="table table-hover align-middle w-100" data-datatable>
                        <thead>
                            <tr>
                                <th>@lang('Vehicle')</th>
                                <th>@lang('Reason')</th>
                                <th class="d-none d-md-table-cell">@lang('Mechanics')</th>
                                <th class="text-end no-sort">@lang('Actions')</th>
                            </tr>
                        </thead>
                        <tbody>
                            @foreach ($voids as $void)
                                <tr>
                                    <td>
                                        <a href="{{ route('service-orders.show', $void->serviceOrder) }}">{{ $void->serviceOrder->serviceRequest->vehicle->plate }}</a>
                                        <div class="small text-body-secondary">#{{ $void->service_order_id }}</div>
                                    </td>
                                    <td>{{ $void->reason }}</td>
                                    <td class="d-none d-md-table-cell">{{ $void->requestedBy->name }}</td>
                                    <td class="text-end">
                                        <div class="d-inline-flex gap-1">
                                            <a href="{{ route('voids.show', $void) }}" data-modal class="btn btn-sm portal-action portal-action-primary" aria-label="@lang('Authorize')" title="@lang('Authorize')">
                                                <i class="fa-solid fa-check"></i>
                                            </a>
                                            <form method="post" action="{{ route('voids.reject', $void) }}" data-confirm="{{ __('Reject') }}: {{ $void->reason }}" data-confirm-button="@lang('Reject')" data-confirm-reason>
                                                @csrf
                                                <button type="submit" class="btn btn-sm portal-action portal-action-danger" aria-label="@lang('Reject')" title="@lang('Reject')">
                                                    <i class="fa-solid fa-xmark"></i>
                                                </button>
                                            </form>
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
