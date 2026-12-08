@extends('layouts.home')

@section('contenido')
    <div class="container-fluid px-3 px-lg-4 py-4">
        @include('partials.page-header', ['title' => __('Alerts'), 'subtitle' => __('Notices that need your attention.')])

        @if ($messages->isEmpty())
            @include('partials.empty')
        @else
            <div class="card bg-surface border rounded-4">
                <div class="card-body table-responsive p-3">
                    <table class="table table-hover align-middle w-100" data-datatable>
                        <thead>
                            <tr>
                                <th>@lang('Detail')</th>
                                <th class="d-none d-md-table-cell">@lang('Date')</th>
                                <th class="text-end no-sort">@lang('Actions')</th>
                            </tr>
                        </thead>
                        <tbody>
                            @foreach ($messages as $message)
                                @php($pending = $message->read_at === null && $message->alert?->status === \App\Enums\AlertStatusEnum::Triggered)
                                <tr>
                                    <td>
                                        <div @class(['fw-semibold' => $pending])>{{ __($message->alert?->alertType->name) }}</div>
                                        <div class="small text-body-secondary">{{ $message->alert?->message }}</div>
                                    </td>
                                    <td class="d-none d-md-table-cell" data-order="{{ $message->sent_at?->timestamp }}">{{ $message->sent_at?->timezone('America/Bogota')->format('d/m/Y H:i') }}</td>
                                    <td class="text-end">
                                        @if ($pending)
                                            <form method="post" action="{{ route('notifications.handle', $message) }}">
                                                @csrf
                                                <button type="submit" class="btn btn-sm portal-action portal-action-primary" aria-label="@lang('Mark as handled')" title="@lang('Mark as handled')">
                                                    <i class="fa-solid fa-check"></i>
                                                </button>
                                            </form>
                                        @else
                                            <span class="badge rounded-pill bg-success-subtle text-success-emphasis"><i class="fa-solid fa-check me-1"></i>@lang('Handled')</span>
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
