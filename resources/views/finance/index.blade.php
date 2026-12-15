@extends('layouts.home')

@section('contenido')
    @php($money = fn ($value) => \App\Models\SystemSetting::money($value))
    <div class="container-fluid px-3 px-lg-4 py-4">
        @include('partials.page-header', ['title' => __('Finance report'), 'subtitle' => __('Parts received on credit in the month, for the month-end cut-off.')]
            + ['actionUrl' => route('finance.export', request()->query()), 'actionLabel' => __('Export CSV'), 'actionIcon' => 'fa-file-csv', 'actionModal' => false, 'actionOutline' => true])

        <form method="get" class="row g-2 mb-3">
            @if (request('category'))
                <input type="hidden" name="category" value="{{ request('category') }}">
            @endif
            <div class="col-12 col-md-4 col-lg-3">
                <label class="form-label" for="month">@lang('Month')</label>
                <input type="month" class="form-control" id="month" name="month" value="{{ $month->format('Y-m') }}" data-autosubmit>
            </div>
            <div class="col-12 col-md-4 col-lg-3">
                <label class="form-label" for="supplier_id">@lang('Supplier')</label>
                <select class="form-select" id="supplier_id" name="supplier_id" data-autosubmit>
                    <option value="">@lang('All')</option>
                    @foreach ($suppliers as $id => $name)
                        <option value="{{ $id }}" @selected(request('supplier_id') == $id)>{{ $name }}</option>
                    @endforeach
                </select>
            </div>
        </form>
        @include('partials.category-filter')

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
    </div>
@endsection
