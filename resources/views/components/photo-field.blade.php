{{--
    Campo de fotos reutilizable: cámara en vivo, subir archivos y miniaturas.
    El input con el nombre dado contiene siempre los archivos elegidos (lógica en resources/js/camera.js).
    Uso: <x-photo-field name="photo" required /> · <x-photo-field name="photo" multiple />
--}}
@props(['name' => 'photo', 'multiple' => false, 'required' => false, 'upload' => true])

<div {{ $attributes->class(['position-relative']) }} data-photo-field @if ($multiple) data-multiple @endif>
    <div class="row g-2 mb-2">
        <div @class(['col-12', 'col-sm-6' => $upload])>
            <button type="button" class="btn btn-outline-primary portal-icon-btn w-100" data-photo-pick="camera"><i class="fa-solid fa-camera me-1"></i>@lang('Take photo')</button>
        </div>
        @if ($upload)
            <div class="col-12 col-sm-6">
                <button type="button" class="btn btn-outline-primary portal-icon-btn w-100" data-photo-pick="files"><i class="fa-solid fa-upload me-1"></i>@lang($multiple ? 'Upload files' : 'Upload file')</button>
            </div>
        @endif
    </div>

    <div class="alert alert-warning d-none" role="alert" data-photo-error></div>

    <div class="d-none mb-2" data-camera-box>
        <video class="w-100 rounded-3 bg-black" playsinline muted autoplay data-camera-video></video>
        <div class="row g-2 mt-1">
            <div class="col-6"><button type="button" class="btn btn-outline-secondary portal-icon-btn w-100" data-camera-close>@lang('Close camera')</button></div>
            <div class="col-6"><button type="button" class="btn btn-primary portal-icon-btn w-100" data-camera-shot><i class="fa-solid fa-circle-dot me-1"></i>@lang('Capture')</button></div>
        </div>
    </div>

    <input type="file" class="d-none" accept="image/*" capture="environment" data-photo-native="camera" tabindex="-1" aria-hidden="true">
    @if ($upload)
        <input type="file" class="d-none" accept="image/*" @if ($multiple) multiple @endif data-photo-native="files" tabindex="-1" aria-hidden="true">
    @endif
    <input type="file" class="visually-hidden" name="{{ $name }}" accept="image/*" @if ($multiple) multiple @endif @required($required) tabindex="-1" aria-hidden="true" data-photo-store>

    <div class="row g-2" data-photo-staged></div>
</div>
