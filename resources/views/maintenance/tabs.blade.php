<ul class="nav nav-underline mb-3">
    @foreach (['maintenance.index' => ['fa-calendar-days', __('Calendar')], 'maintenance.plans' => ['fa-list-check', __('Plans')]] as $route => [$icon, $text])
        <li class="nav-item">
            <a @class(['nav-link portal-icon-btn d-flex align-items-center gap-2', 'active' => request()->routeIs($route)]) href="{{ route($route, array_filter(['category' => request('category')])) }}"><i class="fa-solid {{ $icon }}"></i>{{ $text }}</a>
        </li>
    @endforeach
</ul>
