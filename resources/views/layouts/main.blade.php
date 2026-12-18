<!DOCTYPE html>
<html lang="{{ app()->getLocale() }}" class="@if (Session::get('theme') === 'dark') dark-theme @endif">

<head>
    <meta charset="UTF-8">
    {{-- Samsung Internet oscurece las páginas que no declaran sus temas; el script ajusta el activo. --}}
    <meta name="color-scheme" content="light dark">
    {{-- Antes de pintar, para evitar el destello claro. Clave propia: Filament usa "theme". --}}
    <script>
        (() => {
            const read = (key) => { try { return localStorage.getItem(key); } catch { return null; } };
            const saved = read('portal-theme');
            const prefersDark = window.matchMedia('(prefers-color-scheme: dark)').matches;
            document.documentElement.dataset.bsTheme = saved === 'light' || saved === 'dark' ? saved : (prefersDark ? 'dark' : 'light');
            document.querySelector('meta[name="color-scheme"]').content = document.documentElement.dataset.bsTheme === 'dark' ? 'dark' : 'only light';
            document.documentElement.classList.toggle('portal-sidebar-collapsed', read('portal-sidebar') === 'collapsed');
        })();
    </script>
    @head
    <meta http-equiv="X-UA-Compatible" content="ie=edge">
    @stack('additional-meta')

    {{--
    <link rel="icon" href="/images/favicon_128x128.png" sizes="128x128" type="image/png">
    <link rel="icon" href="/images/favicon_64x64.png" sizes="64x64" type="image/png">
    <link rel="icon" href="/images/favicon_48x48.png" sizes="48x48" type="image/png">
    <link rel="icon" href="/images/favicon_24x24.png" sizes="24x24" type="image/png"> --}}

    <link rel="stylesheet" href="{{ asset('fonts/filament/filament/inter/index.css') }}">
    @vite(['resources/scss/app.scss', 'resources/css/app.css', 'resources/js/app.js'])
    <meta name="map-tiles" content="{{ config('services.maps.tile_url') }}" data-attribution="{{ config('services.maps.attribution') }}">
    @stack('css')
    @PwaHead
</head>

<body>
    @if (! app()->isProduction() && ! config('custom.force_test_site_warning_disable', false))
        <div class="test-site-warning-banner bg-warning text-dark text-center fw-bold py-1 px-2 small shadow-sm d-print-none" role="alert">
            <i class="fa-solid fa-triangle-exclamation me-1"></i>
            @lang('TEST SITE') &mdash; @lang('Environment'): <span class="text-uppercase">{{ app()->environment() }}</span>
        </div>
    @endif
    {{-- <x-mensajes /> --}}
    @yield('content')
    @include('partials.loader')
    @stack('scripts')
    @RegisterServiceWorkerScript
</body>

</html>
