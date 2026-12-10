@extends('layouts.home')

@section('contenido')
    <div class="container-fluid px-3 px-lg-4 py-4">
        @include('partials.page-header', ['title' => __('Activity log'), 'backUrl' => route('menu.show', 'catalogs'), 'subtitle' => __('Latest :count records.', ['count' => $limit])])

        <form class="row g-2 mb-3" method="get">
            <div class="col-12 col-md-4 col-lg-3">
                <label class="form-label" for="action">@lang('Action')</label>
                <select class="form-select" id="action" name="action" data-autosubmit>
                    <option value="">@lang('All')</option>
                    @foreach ($actions as $action)
                        <option value="{{ $action->value }}" @selected(request('action') === $action->value)>{{ $action->label() }}</option>
                    @endforeach
                </select>
            </div>
            <div class="col-12 col-md-4 col-lg-3">
                <label class="form-label" for="entity">@lang('Record')</label>
                <select class="form-select" id="entity" name="entity" data-autosubmit>
                    <option value="">@lang('All')</option>
                    @foreach ($entities as $entity)
                        <option value="{{ $entity }}" @selected(request('entity') === $entity)>{{ $entity }}</option>
                    @endforeach
                </select>
            </div>
        </form>

        @if ($logs->isEmpty())
            @include('partials.empty')
        @else
            <div class="card bg-surface border rounded-4">
                <div class="card-body table-responsive p-3">
                    <table class="table table-hover align-middle w-100" data-datatable>
                        <thead>
                            <tr>
                                <th>@lang('Date')</th>
                                <th class="d-none d-md-table-cell">@lang('User')</th>
                                <th>@lang('Action')</th>
                                <th>@lang('Record')</th>
                                <th class="text-end no-sort">@lang('Actions')</th>
                            </tr>
                        </thead>
                        <tbody>
                            @foreach ($logs as $log)
                                <tr>
                                    <td data-order="{{ $log->date->timestamp }}">{{ $log->date->timezone('America/Bogota')->format('d/m/Y H:i') }}</td>
                                    <td class="d-none d-md-table-cell">{{ $log->user?->name ?? '—' }}</td>
                                    <td><span class="badge rounded-pill bg-info-subtle text-info-emphasis">{{ $log->action->label() }}</span></td>
                                    <td class="text-break">{{ $log->entity }} #{{ $log->entity_id }}</td>
                                    <td class="text-end">
                                        <a href="{{ route('activity-log.show', $log) }}" data-modal class="btn btn-sm portal-action portal-action-primary" aria-label="@lang('Detail')" title="@lang('Detail')">
                                            <i class="fa-solid fa-eye"></i>
                                        </a>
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
