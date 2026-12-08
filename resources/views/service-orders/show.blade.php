@extends('layouts.home')

@section('contenido')
    @php($local = fn ($date) => $date?->timezone('America/Bogota')->format('d/m/Y H:i') ?? '—')
    <div class="container-fluid px-3 px-lg-4 py-4">
        @include('partials.page-header', ['title' => __('Order #:id', ['id' => $order->id]), 'subtitle' => $order->serviceRequest->vehicle->plate.' · '.$order->workshop->name])

        <div class="card bg-surface border rounded-4 mb-3">
            <dl class="card-body row g-3 mb-0">
                @foreach ([__('Status') => $order->status->label(), __('Mechanics') => $order->serviceRequest->mechanic->name, __('Start') => $local($order->started_at),
                    __('Finish') => $local($order->finished_at), __('Minutes (net / estimated)') => ($order->net_minutes ?? '—').' / '.($order->estimated_minutes ?? '—'), __('Cost') => $order->total_cost] as $label => $value)
                    <div class="col-6 col-md-4">
                        <dt class="small text-body-secondary fw-normal">{{ $label }}</dt>
                        <dd class="fw-medium mb-0">{{ $value }}</dd>
                    </div>
                @endforeach
            </dl>
        </div>

        @foreach ($order->serviceOrderChecklists as $checklist)
            <h2 class="h6 fw-semibold">@lang('Checklist') · {{ $checklist->stage->label() }}</h2>
            <ul class="list-group mb-3">
                @foreach ($checklist->answers as $answer)
                    <li class="list-group-item bg-surface d-flex justify-content-between gap-2">
                        <span>{{ $answer->item->description }} <span class="small text-body-secondary">{{ $answer->note }}</span></span>
                        <span @class(['badge align-self-start', 'bg-danger-subtle text-danger-emphasis' => $answer->result === \App\Enums\ChecklistResultEnum::Failure, 'bg-body-secondary text-body-secondary' => $answer->result !== \App\Enums\ChecklistResultEnum::Failure])>{{ $answer->result->label() }}</span>
                    </li>
                @endforeach
            </ul>
        @endforeach

        @if ($order->evidences->isNotEmpty())
            <h2 class="h6 fw-semibold">@lang('Photos')</h2>
            <div class="row g-2 mb-3">
                @foreach ($order->evidences as $evidence)
                    <figure class="col-6 col-md-3 mb-0">
                        <a href="{{ route('service-orders.evidence', $evidence) }}" target="_blank">
                            <img class="img-fluid rounded-3 border" src="{{ route('service-orders.evidence', $evidence) }}" alt="{{ $evidence->type->label() }}" loading="lazy">
                        </a>
                        <figcaption class="small text-body-secondary">{{ $evidence->type->label() }} · {{ $local($evidence->device_date) }}</figcaption>
                    </figure>
                @endforeach
            </div>
        @endif

        @if ($order->signatures->isNotEmpty())
            <h2 class="h6 fw-semibold">@lang('Signatures')</h2>
            <div class="row g-2 mb-3">
                @foreach ($order->signatures as $signature)
                    <figure class="col-12 col-md-6 mb-0">
                        <img class="img-fluid bg-white rounded-3 border" src="{{ route('service-orders.signature', $signature) }}" alt="@lang('Signature')">
                        <figcaption class="small text-body-secondary">{{ $signature->stage->label() }} · {{ $signature->signer_name }} ({{ $signature->signer_document }})</figcaption>
                    </figure>
                @endforeach
            </div>
        @endif

        @if ($order->locationEvents->isNotEmpty())
            <h2 class="h6 fw-semibold">@lang('Location')</h2>
            <ul class="list-group mb-3">
                @foreach ($order->locationEvents as $event)
                    <li class="list-group-item bg-surface">
                        {{ $event->action->label() }} · <strong @class(['text-danger' => $event->result === \App\Enums\LocationResultEnum::Outside])>{{ $event->result->label() }}</strong>
                        @if ($event->distance_meters !== null)
                            · {{ round((float) $event->distance_meters) }} m
                        @endif
                        @if ($event->latitude !== null)
                            · <a href="https://www.openstreetmap.org/?mlat={{ $event->latitude }}&mlon={{ $event->longitude }}" target="_blank" rel="noopener noreferrer">@lang('Map')</a>
                        @endif
                        <div class="small text-body-secondary">{{ $local($event->device_date) }} {{ $event->comment }}</div>
                    </li>
                @endforeach
            </ul>
        @endif

        <a class="btn btn-link portal-icon-btn" href="{{ route('service-orders.index') }}">@lang('Back')</a>
    </div>
@endsection
