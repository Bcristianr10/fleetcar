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
                        <thead class="d-none d-md-table-header-group">
                            <tr>
                                <th>@lang('Detail')</th>
                                <th class="d-none d-md-table-cell">@lang('Date')</th>
                                <th class="text-end no-sort">@lang('Actions')</th>
                            </tr>
                        </thead>
                        <tbody>
                            @foreach ($messages as $message)
                                @php($unread = $message->read_at === null)
                                @php($open = $message->alert?->status === \App\Enums\AlertStatusEnum::Triggered)
                                <tr>
                                    <td class="text-break px-1 px-md-2">
                                        @php($linked = $message->alert?->hasDetail(auth()->user()))
                                        <{{ $linked ? 'a' : 'div' }} class="d-flex align-items-center gap-2 text-reset text-decoration-none" @if ($linked) href="{{ route('notifications.open', $message) }}" @endif>
                                            <div class="flex-grow-1 min-w-0">
                                                <div @class(['fw-semibold' => $unread])>{{ __($message->alert?->alertType->name) }}</div>
                                                <div class="small text-body-secondary">{{ $message->alert?->message }}</div>
                                                <div class="small text-body-secondary d-md-none mt-1"><i class="fa-solid fa-clock me-1"></i>{{ $message->sent_at?->timezone('America/Bogota')->format('d/m/Y H:i') }}</div>
                                            </div>
                                            @if ($linked)
                                                <i class="fa-solid fa-chevron-right small text-primary flex-shrink-0" aria-hidden="true"></i>
                                            @endif
                                        </{{ $linked ? 'a' : 'div' }}>
                                    </td>
                                    <td class="d-none d-md-table-cell" data-order="{{ $message->sent_at?->timestamp }}">{{ $message->sent_at?->timezone('America/Bogota')->format('d/m/Y H:i') }}</td>
                                    <td class="text-end align-top px-1 px-md-2">
                                        <div class="d-inline-flex flex-column flex-md-row align-items-end gap-1">
                                            @if ($unread)
                                                <form method="post" action="{{ route('notifications.read', $message) }}">
                                                    @csrf
                                                    <button type="submit" class="btn btn-sm portal-action portal-action-primary" aria-label="@lang('Mark as read')" title="@lang('Mark as read')">
                                                        <i class="fa-solid fa-envelope-open"></i>
                                                    </button>
                                                </form>
                                            @endif
                                            @if ($open)
                                                <form method="post" action="{{ route('notifications.handle', $message) }}" data-confirm="{{ __('Mark as handled for everyone?') }} {{ $message->alert->message }}" data-confirm-button="@lang('Mark as handled')">
                                                    @csrf
                                                    <button type="submit" class="btn btn-sm portal-action portal-action-primary" aria-label="@lang('Mark as handled')" title="@lang('Mark as handled')">
                                                        <i class="fa-solid fa-check"></i>
                                                    </button>
                                                </form>
                                            @else
                                                <span class="badge rounded-pill bg-success-subtle text-success-emphasis align-self-center" title="@lang('Handled')"><i class="fa-solid fa-check me-md-1"></i><span class="visually-hidden d-md-none">@lang('Handled')</span><span class="d-none d-md-inline">@lang('Handled')</span></span>
                                            @endif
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
