@foreach (['light', 'dark'] as $theme)
    <span class="brand-logos brand-logos-{{ $theme }} align-items-center justify-content-center gap-2 gap-sm-3">
        @foreach (\App\Helpers\Logos::for($theme, $set ?? 'logos') as $logo)
            @unless ($loop->first)
                <span class="vr"></span>
            @endunless
            <img src="{{ $logo['url'] }}" alt="{{ $logo['alt'] }}">
        @endforeach
    </span>
@endforeach
