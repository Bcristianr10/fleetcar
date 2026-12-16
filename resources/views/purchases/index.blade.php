@extends('layouts.home')

@section('contenido')
    <div class="container-fluid px-3 px-lg-4 py-4">
        @include('partials.page-header', ['title' => $title] + (auth()->user()->can(\App\Enums\PermissionsEnum::ManagePurchaseOrders->value) && $routeName === 'purchases.index'
            ? ['actionUrl' => route('purchases.create'), 'actionLabel' => __('New order')] : []))

        @if ($routeName === 'purchases.index')
            <ul class="nav nav-underline flex-nowrap overflow-x-auto mb-3">
                <li class="nav-item"><a @class(['nav-link text-nowrap', 'active' => ! $status]) href="{{ route('purchases.index') }}">@lang('All')</a></li>
                @foreach (\App\Enums\PurchaseOrderStatusEnum::cases() as $option)
                    <li class="nav-item">
                        <a @class(['nav-link text-nowrap', 'active' => $status === $option]) href="{{ route('purchases.index', ['status' => $option->value]) }}">{{ $option->label() }}</a>
                    </li>
                @endforeach
            </ul>
        @endif

        @if ($routeName === 'approvals.index')
            @include('partials.decision-help', [
                'why' => __('Every new or adjusted purchase order needs approval.'),
                'approve' => __('The goods can be received. Stock changes only when they are received.'),
                'reject' => __('It goes back to its creator, who can adjust it and send it again.'),
            ])
        @endif

        @include('partials.since-filter')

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
                            @if ($routeName === 'approvals.index')
                                <th class="text-end">@lang('Estimated total')</th>
                            @endif
                            <th class="text-end no-sort">@lang('Actions')</th>
                            </tr>
                        </thead>
                        <tbody>
                            @foreach ($orders as $order)
                                <tr>
                                    <td>{{ $order->id }}</td>
                                    <td>{{ $order->supplier->name }}
                                        @if ($order->is_emergency)
                                            <span class="badge rounded-pill bg-danger-subtle text-danger-emphasis"><i class="fa-solid fa-bolt me-1"></i>@lang('Emergency purchase')</span>
                                        @endif
                                    </td>
                                    <td class="d-none d-md-table-cell">{{ $order->workshop->name }}</td>
                                    <td class="d-none d-md-table-cell">{{ $order->company->name }}</td>
                                    <td class="d-none d-md-table-cell" data-order="{{ $order->date->timestamp }}">{{ $order->date->timezone('America/Bogota')->format('d/m/Y') }}</td>
                                    <td>@include('partials.status-badge', ['status' => $order->status])</td>
                                    @if ($routeName === 'approvals.index')
                                        @php($total = $order->purchaseOrderLines->sum(fn ($line) => $line->ordered_quantity * $line->estimated_cost))
                                        <td class="text-end" data-order="{{ $total }}">{{ \App\Models\SystemSetting::money($total) }}</td>
                                    @endif
                                    <td class="text-end"><a href="{{ route('purchases.show', $order) }}" class="btn btn-sm portal-action portal-action-primary" aria-label="@lang('View')" title="@lang('View')"><i class="fa-solid fa-eye"></i></a></td>
                                </tr>
                            @endforeach
                        </tbody>
                    </table>
                </div>
            </div>
        @endif
    </div>
@endsection
