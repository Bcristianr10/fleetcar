@props(['category' => null, 'vehicle' => null, 'color' => null, 'size' => 'md'])

{{-- Ilustración dúo-tono del equipo; el color sale de la categoría (clase fleet-tile-*) y se adapta al tema. --}}
@php
    $category = $vehicle?->category ?? $category;
    $color = $vehicle?->color ?? $color;
    $color = preg_match('/^#[0-9A-Fa-f]{6}$/', (string) $color) ? $color : null;
    $key = $category?->value ?? 'UNSET';
@endphp
<span {{ $attributes->class(['fleet-tile', 'fleet-tile-'.strtolower($key), 'fleet-tile-'.$size])->merge($color ? ['style' => '--fleet-tint: '.$color] : []) }} role="img" aria-label="{{ $category?->label() ?? __('Uncategorized') }}">
    <svg viewBox="0 0 64 40" aria-hidden="true" focusable="false">
        @switch($key)
            @case('TRACTOR')
                <rect class="fleet-dark" x="2" y="27" width="60" height="4" rx="2"/>
                <rect class="fleet-shade" x="4" y="23" width="24" height="4" rx="1.5"/>
                <rect class="fleet-dark" x="27" y="6" width="2.5" height="19" rx="1.25"/>
                <path class="fleet-body" d="M31 27V12.5A3.5 3.5 0 0 1 34.5 9H44a4 4 0 0 1 3.3 1.8L53 19.5a6 6 0 0 1 1 3.3V27z"/>
                <path class="fleet-glass" d="M37 12.5h6.2l4.2 6.5H37z"/>
                <rect class="fleet-shade" x="53" y="22" width="9" height="5" rx="2"/>
                @break
            @case('CHASSIS')
                <rect class="fleet-dark" x="2" y="27" width="58" height="3.5" rx="1.75"/>
                <rect class="fleet-body" x="4" y="7" width="54" height="17" rx="2.5"/>
                @foreach ([12, 20, 28, 36, 44, 52] as $x)
                    <rect class="fleet-shade" x="{{ $x }}" y="10" width="2" height="11" rx="1"/>
                @endforeach
                <rect class="fleet-shade" x="4" y="22.5" width="54" height="3" rx="1.5"/>
                <rect class="fleet-dark" x="9" y="30" width="2.5" height="6" rx="1"/>
                @break
            @case('GENERATOR')
                <rect class="fleet-dark" x="4" y="33" width="56" height="3" rx="1.5"/>
                <rect class="fleet-body" x="5" y="8" width="54" height="25" rx="4"/>
                <rect class="fleet-glass" x="10" y="13" width="26" height="15" rx="2"/>
                @foreach ([15, 19.5, 24, 28.5] as $x)
                    <rect class="fleet-shade" x="{{ $x }}" y="15.5" width="2" height="10" rx="1"/>
                @endforeach
                <path class="fleet-glass" d="M49 12.5 43.5 21h4.2l-1.2 7.5L53 19.5h-4.3z"/>
                <circle class="fleet-shade" cx="53" cy="13" r="1.6"/>
                @break
            @case('HEAVY')
                <rect class="fleet-dark" x="4" y="29" width="36" height="8" rx="4"/>
                <circle class="fleet-glass" cx="11" cy="33" r="1.8"/><circle class="fleet-glass" cx="33" cy="33" r="1.8"/>
                <rect class="fleet-body" x="10" y="14" width="22" height="15" rx="3"/>
                <path class="fleet-glass" d="M14 17.5h9v7h-9z"/>
                <path class="fleet-dark" d="M30 20 44 7l3.5 3.4-10 9.6z"/>
                <path d="M46 9 56 20" fill="none" stroke="currentColor" stroke-width="3.4" stroke-linecap="round" class="fleet-stroke"/>
                <path class="fleet-shade" d="M52 19h9l-2 7.5a2 2 0 0 1-2 1.5h-3.6a2 2 0 0 1-2-1.7z"/>
                @break
            @case('LIGHT')
                <path class="fleet-body" d="M3 26v-6a3 3 0 0 1 3-3h12l5-6.5a3 3 0 0 1 2.4-1.2h12.4a3 3 0 0 1 2.4 1.2l5 6.5h8.3a3 3 0 0 1 3 3v6a2 2 0 0 1-2 2H5a2 2 0 0 1-2-2z"/>
                <path class="fleet-glass" d="M25.5 12.5h5.7v5H21.6zM34 12.5h6.5l3.7 5H34z"/>
                <rect class="fleet-shade" x="3" y="23" width="58" height="3" rx="1.5"/>
                @break
            @default
                <rect class="fleet-body" x="6" y="10" width="52" height="20" rx="4"/>
                <path class="fleet-glass" d="M24 16h16v8H24z"/>
        @endswitch
        @if (in_array($key, ['TRACTOR', 'CHASSIS', 'LIGHT'], true))
            @foreach (match ($key) { 'TRACTOR' => [13, 24, 48], 'CHASSIS' => [38, 48, 56], default => [16, 48] } as $x)
                <circle class="fleet-dark" cx="{{ $x }}" cy="{{ $key === 'LIGHT' ? 28 : 31 }}" r="5"/>
                <circle class="fleet-glass" cx="{{ $x }}" cy="{{ $key === 'LIGHT' ? 28 : 31 }}" r="2"/>
            @endforeach
        @endif
    </svg>
</span>
