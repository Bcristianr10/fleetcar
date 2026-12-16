@extends('layouts.home')

@php
    $money = fn ($value) => \App\Models\SystemSetting::money($value);
    $income = $summary['maintenance'] + $summary['rentals'] + $summary['damages'];
    $balance = $income - $summary['owed'];
    $tabs = [
        'summary' => ['fa-chart-pie', __('Summary'), null],
        'credit' => ['fa-file-invoice-dollar', __('Credit purchases'), $rows->count()],
        'external' => ['fa-handshake', __('External equipment'), $external->count()],
        'rentals' => ['fa-people-carry-box', __('Loan income'), $rentals->count()],
    ];
@endphp

@section('contenido')
    <div class="container-fluid px-3 px-lg-4 py-4">
        @include('partials.page-header', ['title' => __('Finance report'), 'subtitle' => __('What is owed and what comes in, for the month-end cut-off.')])

        <ul class="nav nav-underline mb-3">
            @foreach ($tabs as $key => [$icon, $text, $count])
                <li class="nav-item">
                    <a @class(['nav-link portal-icon-btn d-flex align-items-center gap-2', 'active' => $tab === $key]) href="{{ route('finance.index', ['tab' => $key] + request()->only(['month', 'category'])) }}">
                        <i class="fa-solid {{ $icon }}"></i>{{ $text }}
                        @if ($count !== null)
                            <span class="badge rounded-pill bg-body-secondary text-body">{{ $count }}</span>
                        @endif
                    </a>
                </li>
            @endforeach
        </ul>

        <form method="get" class="row g-2 mb-3">
            <input type="hidden" name="tab" value="{{ $tab }}">
            @if (request('category'))
                <input type="hidden" name="category" value="{{ request('category') }}">
            @endif
            <div class="col-12 col-md-4 col-lg-3">
                <label class="form-label" for="month">@lang('Month')</label>
                <input type="month" class="form-control" id="month" name="month" value="{{ $month->format('Y-m') }}" data-autosubmit>
            </div>
            @if ($tab === 'credit')
                <div class="col-12 col-md-4 col-lg-3">
                    <label class="form-label" for="supplier_id">@lang('Supplier')</label>
                    <select class="form-select" id="supplier_id" name="supplier_id" data-autosubmit>
                        <option value="">@lang('All')</option>
                        @foreach ($suppliers as $id => $name)
                            <option value="{{ $id }}" @selected(request('supplier_id') == $id)>{{ $name }}</option>
                        @endforeach
                    </select>
                </div>
            @endif
        </form>
        @include('partials.category-filter')

        @if ($tab === 'summary')
            <div class="row g-3">
                @foreach ([
                    [__('Owed to suppliers'), $summary['owed'], 'fa-file-invoice-dollar', 'danger', __('Parts received on credit in the month.')],
                    [__('External equipment maintenance'), $summary['maintenance'], 'fa-handshake', 'primary', __('To bill to the owners.')],
                    [__('Rental income'), $summary['rentals'], 'fa-people-carry-box', 'success', __('Rentals that left in the month.')],
                    [__('Damage charges'), $summary['damages'], 'fa-screwdriver-wrench', 'warning', __('Charged for equipment returned damaged in the month.')],
                    [__('Balance'), $balance, 'fa-scale-balanced', $balance >= 0 ? 'success' : 'danger', __('Income minus what is owed.')],
                ] as [$label, $amount, $icon, $color, $hint])
                    <div class="col-12 col-md-6 col-xl">
                        <div class="card bg-surface border rounded-4 h-100">
                            <div class="card-body d-flex align-items-center gap-3 p-3">
                                <span class="portal-date rounded-circle bg-{{ $color }}-subtle text-{{ $color }}-emphasis"><i class="fa-solid {{ $icon }}"></i></span>
                                <div class="min-w-0">
                                    <div class="small text-body-secondary text-break">{{ $label }}</div>
                                    <div class="h5 fw-semibold mb-0 text-break">{{ $money($amount) }}</div>
                                    <div class="small text-body-secondary">{{ $hint }}</div>
                                </div>
                            </div>
                        </div>
                    </div>
                @endforeach
            </div>

            @if ($totals->isNotEmpty())
                <h2 class="h6 fw-semibold mt-4">@lang('Owed by supplier')</h2>
                <div class="row g-2">
                    @foreach ($totals as $supplier => $total)
                        <div class="col-6 col-lg-3">
                            <div class="card bg-surface border rounded-4 h-100">
                                <div class="card-body p-3">
                                    <div class="small text-body-secondary text-break">{{ $supplier }}</div>
                                    <div class="fw-semibold">{{ $money($total) }}</div>
                                </div>
                            </div>
                        </div>
                    @endforeach
                </div>
            @endif
        @elseif ($tab === 'credit')
            @if ($rows->isEmpty())
                @include('partials.empty')
            @else
                <div class="row g-2 mb-3">
                    @foreach ($totals as $supplier => $total)
                        <div class="col-6 col-lg-3">
                            <div class="card bg-surface border rounded-4 h-100">
                                <div class="card-body p-3">
                                    <div class="small text-body-secondary text-break">{{ $supplier }}</div>
                                    <div class="fw-semibold">{{ $money($total) }}</div>
                                </div>
                            </div>
                        </div>
                    @endforeach
                </div>

                <div class="card bg-surface border rounded-4">
                    <div class="card-body table-responsive p-3">
                        <table class="table table-hover align-middle w-100" data-datatable>
                            <thead>
                                <tr>
                                    <th>@lang('Item')</th>
                                    <th class="text-end">@lang('Quantity')</th>
                                    <th>@lang('Destination')</th>
                                    <th class="text-end">@lang('Total')</th>
                                    <th class="d-none d-md-table-cell">@lang('Supplier')</th>
                                    <th class="d-none d-lg-table-cell">@lang('Date')</th>
                                    <th class="d-none d-md-table-cell">@lang('Used on')</th>
                                    <th class="text-end d-none d-lg-table-cell">@lang('Still in stock')</th>
                                </tr>
                            </thead>
                            <tbody>
                                @foreach ($rows as $row)
                                    <tr>
                                        <td>{{ $row['item'] }}<div class="small text-body-secondary">@lang('Unit cost'): {{ $money($row['unit_cost']) }}</div></td>
                                        <td class="text-end text-nowrap" data-order="{{ $row['quantity'] }}">{{ $row['quantity'] }}</td>
                                        <td>{{ $row['destination'] }}</td>
                                        <td class="text-end" data-order="{{ $row['total'] }}">{{ $money($row['total']) }}</td>
                                        <td class="d-none d-md-table-cell">{{ $row['supplier'] }}<div class="small text-body-secondary">#{{ $row['order'] }} {{ $row['reference'] }}</div></td>
                                        <td class="d-none d-lg-table-cell">{{ $row['date'] }}</td>
                                        <td class="d-none d-md-table-cell">{{ $row['used'] ?: '—' }}</td>
                                        <td class="text-end d-none d-lg-table-cell">{{ $row['stock'] }}</td>
                                    </tr>
                                @endforeach
                            </tbody>
                        </table>
                    </div>
                </div>
            @endif
        @elseif ($tab === 'external')
            @if ($external->isEmpty())
                @include('partials.empty')
            @else
                <div class="card bg-surface border rounded-4 mb-3">
                    <div class="card-body p-3">
                        <div class="small text-body-secondary">@lang('To bill to the owners')</div>
                        <div class="h5 fw-semibold mb-0">{{ $money($summary['maintenance']) }}</div>
                    </div>
                </div>
                <div class="card bg-surface border rounded-4">
                    <div class="card-body table-responsive p-3">
                        <table class="table table-hover align-middle w-100" data-datatable>
                            <thead>
                                <tr>
                                    <th>@lang('Date')</th>
                                    <th>@lang('Vehicle')</th>
                                    <th class="d-none d-md-table-cell">@lang('Owner')</th>
                                    <th class="d-none d-lg-table-cell">@lang('Job')</th>
                                    <th class="d-none d-md-table-cell">@lang('Service order')</th>
                                    <th class="d-none d-lg-table-cell text-end">@lang('Parts margin')</th>
                                    <th class="d-none d-lg-table-cell text-end">@lang('Rescue service')</th>
                                    <th class="text-end">@lang('Amount')</th>
                                </tr>
                            </thead>
                            <tbody>
                                @foreach ($external as $row)
                                    <tr>
                                        <td class="text-nowrap">{{ $row['date'] }}</td>
                                        <td class="fw-medium">{{ $row['vehicle'] }}</td>
                                        <td class="d-none d-md-table-cell">{{ $row['owner'] }}</td>
                                        <td class="d-none d-lg-table-cell">{{ $row['jobs'] }}</td>
                                        <td class="d-none d-md-table-cell"><a href="{{ route('service-orders.print', $row['order_id']) }}" target="_blank" rel="noopener" title="@lang('Customer report')"><i class="fa-solid fa-file-pdf me-1"></i>{{ $row['order'] }}</a></td>
                                        <td class="d-none d-lg-table-cell text-end text-nowrap" data-order="{{ $row['margin'] }}">{{ $money($row['margin']) }}</td>
                                        <td class="d-none d-lg-table-cell text-end text-nowrap" data-order="{{ $row['rescue'] }}">{{ $money($row['rescue']) }}</td>
                                        <td class="text-end text-nowrap" data-order="{{ $row['amount'] }}">{{ $money($row['amount']) }}</td>
                                    </tr>
                                @endforeach
                            </tbody>
                        </table>
                    </div>
                </div>
            @endif
        @else
            @if ($rentals->isEmpty())
                @include('partials.empty')
            @else
                <div class="card bg-surface border rounded-4 mb-3">
                    <div class="card-body p-3">
                        <div class="small text-body-secondary">@lang('Loan income')</div>
                        <div class="h5 fw-semibold mb-0">{{ $money($summary['rentals'] + $summary['damages']) }}</div>
                    </div>
                </div>
                <div class="card bg-surface border rounded-4">
                    <div class="card-body table-responsive p-3">
                        <table class="table table-hover align-middle w-100" data-datatable>
                            <thead>
                                <tr>
                                    <th>@lang('Date')</th>
                                    <th>@lang('Vehicle')</th>
                                    <th>@lang('Borrower')</th>
                                    <th class="d-none d-md-table-cell">@lang('Loan type')</th>
                                    <th class="d-none d-md-table-cell">@lang('Status')</th>
                                    <th class="text-end">@lang('Amount')</th>
                                </tr>
                            </thead>
                            <tbody>
                                @foreach ($rentals as $row)
                                    <tr>
                                        <td class="text-nowrap">{{ $row['date'] }}</td>
                                        <td class="fw-medium"><a href="{{ route('asset-loans.show', $row['loan_id']) }}" target="_blank" rel="noopener">{{ $row['vehicle'] }}</a></td>
                                        <td>{{ $row['borrower'] }}</td>
                                        <td class="d-none d-md-table-cell">{{ $row['type'] }}</td>
                                        <td class="d-none d-md-table-cell">{{ $row['status'] }}</td>
                                        <td class="text-end text-nowrap" data-order="{{ $row['amount'] }}">{{ $money($row['amount']) }}</td>
                                    </tr>
                                @endforeach
                            </tbody>
                        </table>
                    </div>
                </div>
            @endif
        @endif
    </div>
@endsection
