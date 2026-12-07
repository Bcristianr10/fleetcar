<header class="d-flex flex-wrap align-items-center justify-content-between gap-2 mb-3">
    <div class="min-w-0">
        <h1 class="h4 fw-semibold mb-1">{{ $title }}</h1>
        @isset($subtitle)
            <p class="text-body-secondary mb-0">{{ $subtitle }}</p>
        @endisset
    </div>
    @isset($actionUrl)
        <a href="{{ $actionUrl }}" data-modal class="btn btn-primary portal-icon-btn d-inline-flex align-items-center gap-2">
            <i class="fa-solid fa-plus"></i>{{ $actionLabel }}
        </a>
    @endisset
</header>
