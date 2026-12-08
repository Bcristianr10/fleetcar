@php
    $sections = \App\Enums\PortalSectionEnum::menuFor(auth()->user());
    $primary = $sections->count() > 5 ? $sections->take(4) : $sections;
    $more = $sections->slice($primary->count());
@endphp

@if ($sections->isNotEmpty())
    <nav class="portal-bottombar nav nav-justified flex-nowrap portal-mobile-only fixed-bottom bg-surface border-top d-print-none"
        aria-label="@lang('Main menu')">
        @foreach ($primary as $section)
            <a href="{{ $section->url() }}" @class(['nav-link portal-bottombar-link', 'active fw-semibold' => $section->isActive()])
                @if ($section->isActive()) aria-current="page" @endif>
                <span class="position-relative">
                    <i class="fa-solid {{ $section->icon() }} fa-fw fs-5"></i>
                    @include('partials.pending-badge', ['count' => $section->pendingCount(), 'class' => 'position-absolute top-0 start-100 translate-middle'])
                </span>
                <span class="text-truncate mw-100">{{ $section->label() }}</span>
            </a>
        @endforeach

        @if ($more->isNotEmpty())
            <button type="button" @class(['nav-link portal-bottombar-link border-0 bg-transparent', 'active fw-semibold' => $more->contains->isActive()])
                data-bs-toggle="offcanvas" data-bs-target="#portal-more" aria-controls="portal-more">
                <span class="position-relative">
                    <i class="fa-solid fa-ellipsis fa-fw fs-5"></i>
                    @include('partials.pending-badge', ['count' => $more->sum->pendingCount(), 'class' => 'position-absolute top-0 start-100 translate-middle'])
                </span>
                <span class="text-truncate mw-100">@lang('More')</span>
            </button>
        @endif
    </nav>

    @if ($more->isNotEmpty())
        <div class="offcanvas offcanvas-bottom h-auto mh-100 rounded-top-4 bg-surface" tabindex="-1" id="portal-more"
            aria-labelledby="portal-more-title">
            <div class="offcanvas-header">
                <h2 class="offcanvas-title h5 fw-semibold" id="portal-more-title">@lang('More')</h2>
                <button type="button" class="btn-close" data-bs-dismiss="offcanvas" aria-label="@lang('Close')"></button>
            </div>
            <div class="offcanvas-body pt-0">
                <div class="nav nav-pills flex-column gap-1">
                    @foreach ($more as $section)
                        <a href="{{ $section->url() }}" @class(['nav-link py-3', 'active' => $section->isActive()])
                            @if ($section->isActive()) aria-current="page" @endif>
                            <i class="fa-solid {{ $section->icon() }} fa-fw me-2"></i>{{ $section->label() }}
                            @include('partials.pending-badge', ['count' => $section->pendingCount(), 'class' => 'ms-2'])
                        </a>
                    @endforeach
                </div>
            </div>
        </div>
    @endif
@endif
