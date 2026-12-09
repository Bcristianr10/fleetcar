<header class="d-flex flex-wrap align-items-center justify-content-between gap-2 mb-3">
    <div class="d-flex align-items-center gap-2 min-w-0">
        @if (isset($backUrl) && ! request()->hasHeader('X-Modal'))
            <a href="{{ $backUrl }}" class="btn btn-sm text-body border rounded-circle d-inline-flex align-items-center justify-content-center flex-shrink-0 d-print-none" style="width: 2.25rem; height: 2.25rem; padding: 0;" aria-label="@lang('Back')" title="@lang('Back')"><i class="fa-solid fa-arrow-left fa-sm"></i></a>
        @endif
        <div class="min-w-0">
            <h1 class="h4 fw-semibold mb-1">{{ $title }}</h1>
            @isset($subtitle)
                <p class="text-body-secondary mb-0">{{ $subtitle }}</p>
            @endisset
        </div>
    </div>
    @isset($actionUrl)
        <a href="{{ $actionUrl }}" @if ($actionModal ?? true) data-modal @endif class="btn {{ ($actionOutline ?? false) ? 'btn-outline-primary btn-sm rounded-pill px-3' : 'btn-primary' }} portal-icon-btn d-inline-flex align-items-center gap-2">
            <i class="fa-solid {{ $actionIcon ?? 'fa-plus' }}"></i>{{ $actionLabel }}
        </a>
    @endisset
</header>
