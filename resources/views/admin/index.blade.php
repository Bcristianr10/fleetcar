@extends('layouts.home')

@section('contenido')
    <div class="container-fluid px-3 px-lg-4 py-4">
        @include('partials.page-header', ['title' => $section->label(), 'backUrl' => route('menu.show', $section->group())] + ($canCreate ? ['actionUrl' => route("{$section->value}.create"), 'actionLabel' => __('New')] : $headerAction))

        @if ($rows->isEmpty())
            @include('partials.empty')
        @else
            <div class="card bg-surface border rounded-4">
                <div class="card-body table-responsive p-3">
                    <table class="table table-hover align-middle w-100" data-datatable>
                        <thead>
                            <tr>
                                @foreach ($columns as $column)
                                    <th @class(['d-none d-md-table-cell' => ! $loop->first && ! $loop->last])>{{ $column }}</th>
                                @endforeach
                                <th class="text-end no-sort">@lang('Actions')</th>
                            </tr>
                        </thead>
                        <tbody>
                            @foreach ($rows as $row)
                                <tr>
                                    @foreach ($row['cells'] as $cell)
                                        <td @class(['text-break', 'd-none d-md-table-cell' => ! $loop->first && ! $loop->last])>
                                            @if (is_bool($cell))
                                                <span class="badge rounded-pill {{ $cell ? 'bg-success-subtle text-success-emphasis' : 'bg-secondary-subtle text-secondary-emphasis' }}">
                                                    <i class="fa-solid {{ $cell ? 'fa-check' : 'fa-ban' }} me-1"></i>{{ $cell ? __('Active') : __('Inactive') }}
                                                </span>
                                            @else
                                                {{ $cell }}
                                            @endif
                                        </td>
                                    @endforeach
                                    <td class="text-end text-nowrap">
                                        @if ($row['edit'] ?? null)
                                            <a href="{{ $row['edit'] }}" data-modal class="btn btn-sm portal-action portal-action-primary" aria-label="@lang('Edit')" title="@lang('Edit')">
                                                <i class="fa-solid fa-pen"></i>
                                            </a>
                                        @endif
                                        @if ($row['delete'] ?? null)
                                            <form method="post" action="{{ $row['delete'] }}" class="d-inline" data-confirm="{{ __('Delete ":name"? This cannot be undone.', ['name' => $row['name']]) }}" data-confirm-button="@lang('Delete')">
                                                @csrf
                                                @method('delete')
                                                <button type="submit" class="btn btn-sm portal-action portal-action-danger" aria-label="@lang('Delete')" title="@lang('Delete')">
                                                    <i class="fa-solid fa-trash"></i>
                                                </button>
                                            </form>
                                        @endif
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
