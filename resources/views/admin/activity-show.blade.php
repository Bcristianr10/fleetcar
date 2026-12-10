@extends(request()->hasHeader('X-Modal') ? 'layouts.modal' : 'layouts.home')

@section('contenido')
    <div class="container-fluid px-3 px-lg-4 pb-4 {{ request()->hasHeader('X-Modal') ? '' : 'pt-4' }}">
        @include('partials.page-header', ['title' => "{$log->entity} #{$log->entity_id}", 'backUrl' => route('activity-log.index'), 'subtitle' => $log->action->label()])

        <dl class="row g-3 mb-0">
            @foreach ([__('User') => $log->user?->name ?? '—', __('Date') => $log->date->timezone('America/Bogota')->format('d/m/Y H:i'), 'IP' => $log->ip ?? '—', __('Device') => $log->device ?? '—'] as $label => $value)
                <div class="col-12 col-md-6">
                    <dt class="small text-body-secondary fw-normal">{{ $label }}</dt>
                    <dd class="mb-0 text-break">{{ $value }}</dd>
                </div>
            @endforeach
            @foreach ([__('Before') => $log->old_value, __('After') => $log->new_value] as $label => $value)
                <div class="col-12 col-lg-6">
                    <dt class="small text-body-secondary fw-normal">{{ $label }}</dt>
                    <dd class="mb-0">
                        <pre class="small bg-body-secondary rounded-3 p-2 mb-0 text-break" style="white-space: pre-wrap;">{{ $value === null ? '—' : json_encode($value, JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE) }}</pre>
                    </dd>
                </div>
            @endforeach
        </dl>
    </div>
@endsection
