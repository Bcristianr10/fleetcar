@php
    $user = auth()->user();
    $initials = str($user->name)->explode(' ')->filter()->take(2)->map(fn (string $word): string => str($word)->substr(0, 1)->upper())->implode('');
    $role = $user->getRoleNames()->first();
    $roleLabel = $role ? (\App\Enums\RolesEnum::tryFrom($role)?->label() ?? $role) : null;
    $current = collect(\App\Enums\PortalSectionEnum::cases())->first->isActive();
    $group = $current?->group() ?? collect(\App\Enums\PortalGroupEnum::cases())->first->isActive();
@endphp

<nav class="navbar sticky-top bg-surface border-bottom portal-header py-0">
    <div class="container-fluid flex-nowrap gap-2 px-3 px-lg-4">
        <a class="portal-mobile-only navbar-brand brand-logos-sm d-flex min-w-0 m-0" href="{{ route('home') }}">
            @include('partials.logos', ['set' => 'wordmarks'])
        </a>

        <ol class="portal-desktop-only breadcrumb flex-nowrap small m-0 min-w-0">
            <li class="breadcrumb-item text-body-secondary text-truncate">{{ config('app.name') }}</li>
            @if ($group)
                <li class="breadcrumb-item text-nowrap"><a class="text-reset text-decoration-none" href="{{ $group->url() }}">{{ $group->label() }}</a></li>
            @endif
            @if ($current)
                <li class="breadcrumb-item fw-medium text-nowrap" aria-current="page">
                    <i class="fa-solid {{ $current->icon() }} me-1"></i>{{ $current->label() }}
                </li>
            @endif
        </ol>

        <div class="d-flex align-items-center gap-2 ms-auto">
            @if (\App\Enums\PortalSectionEnum::Notifications->isVisibleTo($user))
                @php($unread = \App\Models\NotificationMessage::where(['user_id' => $user->id, 'channel' => \App\Enums\ChannelEnum::Push])->whereNull('read_at')->whereHas('alert', fn ($query) => $query->where('status', \App\Enums\AlertStatusEnum::Triggered))->count())
                @php($recent = \App\Models\NotificationMessage::with('alert.alertType')->where(['user_id' => $user->id, 'channel' => \App\Enums\ChannelEnum::Push])->latest('id')->limit(5)->get())
                <div class="dropdown">
                    <button type="button" class="btn border-0 portal-icon-btn position-relative d-inline-flex align-items-center justify-content-center"
                        data-bs-toggle="dropdown" aria-expanded="false" aria-label="@lang('Alerts')" title="@lang('Alerts')">
                        <i class="fa-solid fa-bell"></i>
                        @if ($unread)
                            <span class="position-absolute top-0 end-0 badge rounded-pill text-bg-danger">{{ min($unread, 99) }}</span>
                        @endif
                    </button>

                    <div class="dropdown-menu dropdown-menu-end portal-alerts-menu bg-surface border shadow-lg rounded-4 p-2 mt-2">
                        <div class="fw-semibold small px-2 py-2"><i class="fa-solid fa-bell fa-fw me-1"></i>@lang('Alerts')</div>
                        <div class="portal-alerts-list overflow-y-auto">
                            @forelse ($recent as $message)
                                <div class="d-flex gap-2 border-top px-2 py-2">
                                    <span @class(['flex-shrink-0 rounded-circle mt-2', 'bg-danger' => $message->read_at === null, 'bg-secondary-subtle' => $message->read_at !== null]) style="width: .6rem; height: .6rem" aria-hidden="true"></span>
                                    <div class="min-w-0 lh-sm">
                                        <div @class(['small text-break', 'fw-semibold' => $message->read_at === null])>{{ __($message->alert?->alertType->name) }}</div>
                                        <div class="small text-body-secondary text-break">{{ $message->alert?->message }}</div>
                                        <div class="small text-body-secondary">{{ $message->sent_at?->timezone('America/Bogota')->format('d/m/Y H:i') }}</div>
                                    </div>
                                </div>
                            @empty
                                <p class="small text-body-secondary text-center border-top py-3 mb-0">@lang('No records found.')</p>
                            @endforelse
                        </div>
                        <div class="d-grid border-top pt-2">
                            <a href="{{ \App\Enums\PortalSectionEnum::Notifications->url() }}" class="btn btn-outline-primary portal-icon-btn">@lang('View all alerts')</a>
                        </div>
                    </div>
                </div>
            @endif

            <div class="dropdown">
                <button type="button" class="btn portal-user border-0 rounded-3 d-flex align-items-center gap-2 p-1 pe-lg-3"
                    data-bs-toggle="dropdown" data-bs-auto-close="outside" aria-expanded="false" aria-label="@lang('User menu')">
                    <span class="portal-avatar badge text-bg-primary rounded-circle d-flex align-items-center justify-content-center p-0 fs-6">{{ $initials }}</span>
                    <span class="portal-desktop-only flex-column text-start lh-sm">
                        <span class="fw-semibold small">{{ $user->name }}</span>
                        <span class="small text-body-secondary">{{ $roleLabel }}</span>
                    </span>
                </button>

                <ul class="dropdown-menu dropdown-menu-end topbar-menu portal-user-menu bg-surface border shadow-lg rounded-4 p-2 mt-2">
                    <li class="d-flex align-items-center gap-3 px-2 py-2">
                        <span class="portal-avatar badge text-bg-primary rounded-circle d-flex align-items-center justify-content-center p-0 fs-6">{{ $initials }}</span>
                        <div class="lh-sm min-w-0">
                            <div class="fw-semibold small">{{ $user->name }}</div>
                            <div class="text-body-secondary small text-break">{{ $user->email }}</div>
                        </div>
                    </li>
                    <li><hr class="dropdown-divider"></li>
                    <li>
                        <a class="dropdown-item d-flex align-items-center gap-3 rounded-3 px-2 py-2" href="{{ route('profile.edit') }}" data-modal>
                            <i class="fa-solid fa-user fa-fw"></i>
                            <span class="lh-sm">
                                <span class="d-block small fw-semibold">@lang('My profile')</span>
                                <span class="d-block small text-body-secondary">@lang('Name and language')</span>
                            </span>
                        </a>
                    </li>
                    @if ($user->canAccessPanel(filament()->getPanel('admin')))
                        <li>
                            <a class="dropdown-item d-flex align-items-center gap-3 rounded-3 px-2 py-2" href="{{ url('/admin') }}">
                                <i class="fa-solid fa-sliders fa-fw"></i>
                                <span class="lh-sm">
                                    <span class="d-block small fw-semibold">@lang('Admin Panel')</span>
                                    <span class="d-block small text-body-secondary">@lang('Manage users and roles')</span>
                                </span>
                            </a>
                        </li>
                    @endif
                    <li class="d-flex gap-3 px-2 py-2">
                        <i class="fa-solid fa-circle-half-stroke fa-fw mt-1"></i>
                        <div class="flex-grow-1 lh-sm">
                            <div class="small fw-semibold">@lang('Appearance')</div>
                            <div class="small text-body-secondary mb-2">@lang('Light or dark mode')</div>
                            @include('partials.theme-switcher')
                        </div>
                    </li>
                    <li><hr class="dropdown-divider"></li>
                    <li>
                        <form method="post" action="{{ route('logout') }}">
                            @csrf
                            <button type="submit" class="dropdown-item d-flex align-items-center gap-3 rounded-3 px-2 py-2 small fw-semibold">
                                <i class="fa-solid fa-right-from-bracket fa-fw"></i>@lang('Logout')
                            </button>
                        </form>
                    </li>
                </ul>
            </div>
        </div>
    </div>
</nav>
