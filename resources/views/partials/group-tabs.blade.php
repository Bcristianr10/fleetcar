@php
    $current = collect(\App\Enums\PortalSectionEnum::cases())->first->isActive();
@endphp

@if ($group = $current?->group())
    <ul class="nav nav-underline flex-nowrap overflow-x-auto border-bottom px-3 px-lg-4 d-print-none">
        @foreach ($group->sectionsFor(auth()->user()) as $section)
            <li class="nav-item">
                <a href="{{ $section->url() }}" @class(['nav-link portal-icon-btn d-flex align-items-center gap-2 text-nowrap', 'active' => $section === $current])
                    @if ($section === $current) aria-current="page" @endif>
                    <i class="fa-solid {{ $section->icon() }}"></i>{{ $section->label() }}
                </a>
            </li>
        @endforeach
    </ul>
@endif
