<div class="btn-group w-100" role="group" aria-label="@lang('Theme')">
    @foreach (['light' => ['fa-sun', __('Light')], 'dark' => ['fa-moon', __('Dark')], 'auto' => ['fa-desktop', __('Automatic')]] as $value => [$icon, $label])
        <button type="button" class="btn btn-outline-primary theme-option"
            data-theme-value="{{ $value }}" aria-pressed="false" aria-label="{{ $label }}" title="{{ $label }}">
            <i class="fa-solid {{ $icon }}"></i>
        </button>
    @endforeach
</div>
