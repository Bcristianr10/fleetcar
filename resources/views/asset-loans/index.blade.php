@extends('layouts.home')

@section('contenido')
    <div class="container-fluid px-3 px-lg-4 py-4">
        @include('partials.page-header', ['title' => __('Equipment loans'), 'subtitle' => __('Equipment lent to third parties and when it should come back.')] + ($canManage ? ['actionUrl' => route('asset-loans.create'), 'actionLabel' => __('New')] : []))

        <ul class="nav nav-underline mb-3">
            @foreach (['open' => __('Out'), 'returned' => __('Returned'), 'all' => __('All')] as $value => $text)
                <li class="nav-item">
                    <a @class(['nav-link portal-icon-btn d-flex align-items-center', 'active' => $status === $value]) href="{{ route('asset-loans.index', array_filter(['status' => $value, 'category' => request('category')])) }}">{{ $text }}</a>
                </li>
            @endforeach
        </ul>
        @include('partials.category-filter')

        @if ($loans->isEmpty())
            @include('partials.empty')
        @else
            <div class="card bg-surface border rounded-4">
                <div class="card-body table-responsive p-3">
                    <table class="table table-hover align-middle w-100" data-datatable>
                        <thead>
                            <tr>
                                <th>@lang('Vehicle')</th>
                                <th>@lang('Borrower')</th>
                                <th class="d-none d-md-table-cell">@lang('Loan type')</th>
                                <th class="d-none d-md-table-cell">@lang('Condition at departure')</th>
                                <th class="d-none d-md-table-cell">@lang('Condition on return')</th>
                                <th>@lang('Expected return')</th>
                                <th class="d-none d-md-table-cell">@lang('Departure date')</th>
                                <th class="d-none d-lg-table-cell">@lang('Current location')</th>
                            </tr>
                        </thead>
                        <tbody>
                            @foreach ($loans as $loan)
                                <tr>
                                    <td class="fw-medium">
                                        <a class="d-inline-flex align-items-center gap-2 portal-icon-btn text-decoration-none" href="{{ route('asset-loans.show', $loan) }}">
                                            <x-fleet-icon size="sm" :vehicle="$loan->vehicle"/>{{ $loan->vehicle->plate }}
                                        </a>
                                    </td>
                                    <td>{{ $loan->borrower_name }}</td>
                                    <td class="d-none d-md-table-cell">{{ $loan->loanType?->name ?? '—' }}</td>
                                    <td class="d-none d-md-table-cell">
                                        @if ($loan->departure_condition)
                                            <span class="badge rounded-pill bg-{{ $loan->departure_condition->color() }}-subtle text-{{ $loan->departure_condition->color() }}-emphasis">{{ $loan->departure_condition->label() }}</span>
                                        @else
                                            —
                                        @endif
                                    </td>
                                    <td class="d-none d-md-table-cell">
                                        @if ($loan->return_condition)
                                            <span class="badge rounded-pill bg-{{ $loan->return_condition->color() }}-subtle text-{{ $loan->return_condition->color() }}-emphasis">{{ $loan->return_condition->label() }}</span>
                                        @else
                                            —
                                        @endif
                                    </td>
                                    <td data-order="{{ $loan->expected_return_on->timestamp }}">
                                        {{ $loan->expected_return_on->format('d/m/Y') }}
                                        @include('asset-loans.badge', ['loan' => $loan])
                                    </td>
                                    <td class="d-none d-md-table-cell" data-order="{{ $loan->out_on->timestamp }}">{{ $loan->out_on->format('d/m/Y') }}</td>
                                    <td class="d-none d-lg-table-cell">{{ $loan->location }}</td>
                                </tr>
                            @endforeach
                        </tbody>
                    </table>
                </div>
            </div>
        @endif
    </div>
@endsection
