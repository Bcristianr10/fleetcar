@php
    $user = auth()->user();
    $initials = str($user->name)->explode(' ')->filter()->take(2)->map(fn (string $word): string => str($word)->substr(0, 1)->upper())->implode('');
@endphp

<nav class="navbar sticky-top bg-surface topbar-shadow py-2">
    <div class="container flex-nowrap gap-2">
        <a class="navbar-brand brand-logos-sm d-flex min-w-0 m-0" href="{{ route('home') }}">
            @include('partials.logos')
        </a>

        <div class="d-none d-md-flex align-items-center gap-3 me-auto ms-2 min-w-0">
            <span class="topbar-accent rounded-pill"></span>
            <div class="lh-sm text-truncate">
                <div class="topbar-eyebrow text-uppercase text-body-secondary">@lang('Portal')</div>
                <div class="topbar-name fw-bold text-primary text-truncate">{{ config('app.name') }}</div>
            </div>
        </div>

        <div class="dropdown ms-auto">
            <button type="button" class="btn border-0 rounded-pill dropdown-toggle d-flex align-items-center gap-2 p-1 pe-3"
                data-bs-toggle="dropdown" data-bs-auto-close="outside" aria-expanded="false" aria-label="@lang('User menu')">
                <span class="badge text-bg-primary rounded-circle d-flex align-items-center justify-content-center p-0 fs-6"
                    style="width: 40px; height: 40px;">{{ $initials }}</span>
                <span class="d-none d-md-inline fw-semibold small">{{ $user->name }}</span>
            </button>
            <ul class="dropdown-menu dropdown-menu-end topbar-menu bg-surface border-0 shadow rounded-3 mt-2">
                <li class="px-3 py-2">
                    <div class="fw-semibold small">{{ $user->name }}</div>
                    <div class="text-body-secondary small text-break">{{ $user->email }}</div>
                </li>
                <li>
                    <hr class="dropdown-divider">
                </li>
                <li class="px-3 py-1">
                    <div class="text-body-secondary small mb-1">@lang('Theme')</div>
                    @include('partials.theme-switcher')
                </li>
                <li>
                    <hr class="dropdown-divider">
                </li>
                @if ($user->canAccessPanel(filament()->getPanel('admin')))
                    <li>
                        <a class="dropdown-item py-2" href="{{ url('/admin') }}">
                            <i class="fa-solid fa-user-shield fa-fw me-2 text-primary"></i>@lang('Admin Panel')
                        </a>
                    </li>
                    <li>
                        <hr class="dropdown-divider">
                    </li>
                @endif
                <li>
                    <form method="post" action="{{ route('logout') }}">
                        @csrf
                        <button type="submit" class="dropdown-item py-2 text-danger">
                            <i class="fa-solid fa-right-from-bracket fa-fw me-2"></i>@lang('Logout')
                        </button>
                    </form>
                </li>
            </ul>
        </div>
    </div>

    <div class="d-md-none w-100 d-flex align-items-center gap-2 px-3 pt-2 mt-2 border-top">
        <span class="topbar-accent topbar-accent-sm rounded-pill"></span>
        <span class="topbar-eyebrow topbar-name text-uppercase fw-semibold text-body-secondary text-truncate">{{ config('app.name') }}</span>
    </div>
</nav>
