@extends('layouts.home')

@section('contenido')
    <div class="container-fluid px-3 px-lg-4 py-4">
        @include('partials.page-header', ['title' => __('External expenses'), 'subtitle' => __('External expenses waiting for approval.')])
        @include('partials.decision-help', [
            'why' => $threshold > 0
                ? __('Expenses of :amount or more need approval.', ['amount' => \App\Models\SystemSetting::money($threshold)])
                : __('Every external expense needs approval.'),
            'approve' => __('The amount is added to the cost of the service order.'),
            'reject' => __('The order cost does not change and the mechanic is notified of your reason.'),
        ])

        @if ($expenses->isEmpty())
            @include('partials.empty')
        @else
            <div class="card bg-surface border rounded-4">
                <div class="card-body table-responsive p-3">
                    <table class="table table-hover align-middle w-100" data-datatable>
                        <thead>
                            <tr>
                                <th>@lang('Vehicle')</th>
                                <th>@lang('Description')</th>
                                <th class="text-end">@lang('Cost')</th>
                                <th class="d-none d-md-table-cell">@lang('Mechanics')</th>
                                <th class="text-end no-sort">@lang('Actions')</th>
                            </tr>
                        </thead>
                        <tbody>
                            @foreach ($expenses as $expense)
                                <tr>
                                    <td>
                                        @php($vehicle = $expense->serviceOrder->serviceRequest->vehicle)
                                        <div class="d-flex align-items-center gap-2"><x-fleet-icon size="sm" :vehicle="$vehicle"/>{{ $vehicle->plate }}</div>
                                    </td>
                                    <td>
                                        {{ $expense->description }}
                                        @if ($expense->file_url)
                                            <a class="portal-icon-btn d-inline-flex align-items-center gap-1" href="{{ route('service-orders.invoice', $expense) }}" target="_blank"><i class="fa-solid fa-image"></i>@lang('Invoice')</a>
                                        @endif
                                        @if ($expense->invoice_number)
                                            <div class="small text-body-secondary">{{ $expense->invoice_number }}</div>
                                        @endif
                                    </td>
                                    <td class="text-end" data-order="{{ $expense->amount }}">
                                        {{ \App\Models\SystemSetting::money($expense->amount) }}
                                        <div class="small text-body-secondary">@lang('Order #:id', ['id' => $expense->service_order_id]): {{ \App\Models\SystemSetting::money($expense->serviceOrder->total_cost) }} → {{ \App\Models\SystemSetting::money(bcadd($expense->serviceOrder->total_cost, $expense->amount, 2)) }}</div>
                                    </td>
                                    <td class="d-none d-md-table-cell">{{ $expense->registeredBy->name }}</td>
                                    <td class="text-end">
                                        <div class="d-inline-flex gap-1">
                                            @foreach (['approve' => [__('Approve'), 'fa-check', 'primary'], 'reject' => [__('Reject'), 'fa-xmark', 'danger']] as $action => [$label, $icon, $color])
                                                <form method="post" action="{{ route("expenses.{$action}", $expense) }}" data-confirm="{{ $label }}: {{ $expense->description }} ({{ \App\Models\SystemSetting::money($expense->amount) }})" data-confirm-button="{{ $label }}" @if ($action === 'reject') data-confirm-reason @endif>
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
