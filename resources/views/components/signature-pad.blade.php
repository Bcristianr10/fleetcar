{{--
    Área de firma con el dedo o el lápiz. El input oculto guarda la imagen (data URL PNG) al terminar el trazo.
    Uso: <x-signature-pad name="departure_signature" />
--}}
@props(['name' => 'signature', 'label' => null])

<div {{ $attributes }} data-signature-pad>
    <div class="d-flex justify-content-between align-items-center mb-1">
        <span class="form-label mb-0">{{ $label ?? __('Signature') }}</span>
        <button type="button" class="btn btn-link portal-icon-btn" data-signature-pad-clear>@lang('Clear')</button>
    </div>
    <canvas class="portal-signature w-100 border rounded-3" width="600" height="240" aria-label="{{ $label ?? __('Signature') }}"></canvas>
    <input type="hidden" name="{{ $name }}" data-signature-value>
</div>
