@extends('layouts.home')

@section('contenido')
    <div class="container-fluid px-3 px-lg-4 py-4">
        @include('partials.page-header', ['title' => __('Transfers'), 'actionUrl' => route('transfers.create'), 'actionLabel' => __('New transfer')])

        @include('partials.since-filter')

        @if ($transfers->isEmpty())
            @include('partials.empty')
        @else
            <div class="card bg-surface border rounded-4">
                <div class="card-body table-responsive p-3">
                    <table class="table table-hover align-middle w-100" data-datatable>
                        <thead>
                            <tr>
                            <th>#</th>
                            <th>@lang('Origin')</th>
                            <th>@lang('Destination')</th>
                            <th class="d-none d-md-table-cell">@lang('Items')</th>
                            <th class="d-none d-md-table-cell">@lang('Date')</th>
                            <th class="d-none d-md-table-cell">@lang('User')</th>
                            </tr>
                        </thead>
                        <tbody>
                            @foreach ($transfers as $transfer)
                                <tr>
                                    <td>{{ $transfer->id }}</td>
                                    <td>{{ $transfer->sourceWorkshop->name }}</td>
                                    <td>{{ $transfer->destinationWorkshop->name }}</td>
                                    <td class="d-none d-md-table-cell">@foreach ($transfer->stockTransferLines as $line)<div class="small">{{ $line->batch->purchaseOrderLine->item->name }} · {{ $line->quantity }}</div>@endforeach</td>
                                    <td class="d-none d-md-table-cell" data-order="{{ $transfer->date->timestamp }}">{{ $transfer->date->timezone('America/Bogota')->format('d/m/Y H:i') }}</td>
                                    <td class="d-none d-md-table-cell">{{ $transfer->user->name }}</td>
                                </tr>
                            @endforeach
                        </tbody>
                    </table>
                </div>
            </div>
        @endif
    </div>
@endsection
