<aside class="portal-sidebar flex-column bg-body-tertiary border-end d-print-none">
    <div class="d-flex align-items-center justify-content-between gap-2 portal-header px-3 border-bottom">
        <a class="portal-sidebar-hide brand-logos-sm d-flex min-w-0" href="{{ route('home') }}">
            @include('partials.logos', ['set' => 'wordmarks'])
        </a>
        <button type="button" class="btn bg-surface border rounded-3 portal-icon-btn flex-shrink-0 mx-auto me-lg-0" data-sidebar-toggle
            aria-label="@lang('Toggle sidebar')" title="@lang('Toggle sidebar')">
            <i class="fa-solid fa-chevron-left"></i>
        </button>
    </div>

    <nav class="px-2 py-3 overflow-y-auto flex-grow-1" aria-label="@lang('Main menu')">
        <div class="portal-sidebar-hide small text-body-secondary px-2 mb-2">@lang('Menu')</div>
        <ul class="nav flex-column gap-1">
            @foreach (\App\Enums\PortalSectionEnum::menuFor(auth()->user()) as $entry)
                <li class="nav-item">
                    <a href="{{ $entry->url() }}" title="{{ $entry->label() }}"
                        @class(['nav-link portal-sidebar-link d-flex align-items-center gap-2 rounded-3', 'active' => $entry->isActive()])
                        @if ($entry->isActive()) aria-current="page" @endif>
                        <i class="fa-solid {{ $entry->icon() }} fa-fw"></i>
                        <span class="portal-sidebar-label text-truncate">{{ $entry->label() }}</span>
                        @include('partials.pending-badge', ['count' => $entry->pendingCount(), 'class' => 'ms-auto'])
                    </a>
                </li>
            @endforeach
        </ul>
    </nav>
</aside>
