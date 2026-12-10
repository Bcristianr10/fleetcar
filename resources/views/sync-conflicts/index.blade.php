@extends('layouts.home')

@section('contenido')
    <div class="container-fluid px-3 px-lg-4 py-4">
        @include('partials.page-header', ['title' => __('Sync conflicts'), 'subtitle' => __('Actions made offline that need your decision.')])
        @include('partials.decision-help', [
            'why' => __('The phone sent an action that the server could not apply. The detail of each row explains the cause.'),
            'approveTitle' => __('If you apply'),
            'approve' => __('The action is tried again with its original date. If the cause persists, it stays pending.'),
            'rejectTitle' => __('If you discard'),
            'reject' => __('What the mechanic recorded is not saved in the system.'),
        ])

        @if ($operations->isEmpty())
            @include('partials.empty')
        @else
            <div class="card bg-surface border rounded-4">
                <div class="card-body table-responsive p-3">
                    <table class="table table-hover align-middle w-100" data-datatable>
                        <thead>
                            <tr>
                                <th>@lang('Action')</th>
                                <th>@lang('Detail')</th>
                                <th class="d-none d-md-table-cell">@lang('Mechanics')</th>
                                <th class="d-none d-md-table-cell">@lang('Date')</th>
                                <th class="text-end no-sort">@lang('Actions')</th>
                            </tr>
                        </thead>
                        <tbody>
                            @foreach ($operations as $operation)
                                <tr>
                                    <td>
                                        {{ \App\Enums\OfflineOperationTypeEnum::tryFrom($operation->type)?->label() ?? $operation->type }}
                                        <div class="small text-body-secondary">{{ $plates[$operation->payload['vehicle_id'] ?? 0] ?? '' }}</div>
                                    </td>
                                    <td>
                                        {{ $operation->details }}
                                        @if ($note = $operation->payload['justification'] ?? null)
                                            <div class="small text-body-secondary">{{ $note }}</div>
                                        @endif
                                    </td>
                                    <td class="d-none d-md-table-cell">{{ $operation->user->name }}</td>
                                    <td class="d-none d-md-table-cell" data-order="{{ $operation->device_date->timestamp }}">{{ $operation->device_date->timezone('America/Bogota')->format('d/m/Y H:i') }}</td>
                                    <td class="text-end">
                                        <div class="d-inline-flex gap-1">
                                            @foreach (['accept' => [__('Apply'), 'fa-check', 'primary'], 'discard' => [__('Discard'), 'fa-xmark', 'danger']] as $action => [$label, $icon, $color])
                                                <form method="post" action="{{ route("sync-conflicts.{$action}", $operation) }}" data-confirm="{{ $label }}: {{ $operation->details }}" data-confirm-button="{{ $label }}">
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
