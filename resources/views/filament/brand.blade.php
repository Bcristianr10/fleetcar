{{-- El panel no carga el SCSS público: estos estilos son propios de la marca en Filament. --}}
<style>
    .panel-brand { display: flex; align-items: center; gap: .5rem; }
    .panel-brand img { height: 1.75rem; width: auto; }
    .panel-brand-accent { width: 3px; height: 2rem; border-radius: 99px; background: linear-gradient(180deg, #0b1f3a, #5b6678); }
    .panel-brand-text { line-height: 1.2; white-space: nowrap; }
    .panel-brand-eyebrow { font-size: .6rem; letter-spacing: .14em; text-transform: uppercase; opacity: .65; }
    .panel-brand-name { font-size: .75rem; font-weight: 700; color: #0b1f3a; }
    .dark .panel-brand-name { color: #fff; }
    .dark .panel-brand-accent { background: #fff; }

    @media (min-width: 640px) {
        .panel-brand { gap: .75rem; }
        .panel-brand img { height: 2.5rem; }
        .panel-brand-name { font-size: .95rem; }
    }
</style>

<div class="panel-brand">
    <img src="{{ asset('images/pty-hsc-ptyss.png') }}" alt="Logo">
    <span class="panel-brand-accent"></span>
    <div class="panel-brand-text">
        <div class="panel-brand-eyebrow">@lang('Portal')</div>
        <div class="panel-brand-name">{{ config('app.name') }}</div>
    </div>
</div>
