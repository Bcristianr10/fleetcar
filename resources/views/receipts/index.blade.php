@extends('layouts.home')

@section('contenido')
    <div class="container-fluid px-3 px-lg-4 py-4">
        @include('partials.page-header', ['title' => __('Receipts'), 'subtitle' => __('Approved orders waiting for goods.')])

        @if ($orders->isEmpty())
            @include('partials.empty')
        @else
            <div class="card bg-surface border rounded-4">
                <div class="card-body table-responsive p-3">
                    <table class="table table-hover align-middle w-100" data-datatable>
                        <thead>
                            <tr>
                            <th>#</th>
                            <th>@lang('Supplier')</th>
                            <th class="d-none d-md-table-cell">@lang('Workshop')</th>
                            <th class="d-none d-md-table-cell">@lang('Company')</th>
                            <th class="d-none d-md-table-cell">@lang('Date')</th>
                            <th>@lang('Status')</th>
                            <th class="text-end no-sort">@lang('Actions')</th>
                            </tr>
                        </thead>
                        <tbody>
                            @foreach ($orders as $order)
                                <tr>
                                    <td>{{ $order->id }}</td>
                                    <td>{{ $order->supplier->name }}</td>
                                    <td class="d-none d-md-table-cell">{{ $order->workshop->name }}</td>
                                    <td class="d-none d-md-table-cell">{{ $order->company->name }}</td>
                                    <td class="d-none d-md-table-cell" data-order="{{ $order->date->timestamp }}">{{ $order->date->timezone('America/Bogota')->format('d/m/Y') }}</td>
                                    <td>@include('partials.status-badge', ['status' => $order->status])</td>
                                    <td class="text-end"><a href="{{ route('receipts.create', $order) }}" data-modal class="btn btn-sm portal-action portal-action-primary" aria-label="@lang('Receive')" title="@lang('Receive')"><i class="fa-solid fa-truck-ramp-box"></i></a></td>
                                </tr>
                            @endforeach
                        </tbody>
                    </table>
                </div>
            </div>
        @endif
    </div>
@endsection
