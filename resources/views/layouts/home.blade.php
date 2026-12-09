@extends('layouts.main')

@section('content')

@php
    $datatableLanguage = [
        'search' => '',
        'searchPlaceholder' => __('Search'),
        'lengthMenu' => '_MENU_ ' . __('per page'),
        'info' => __('Showing :start to :end of :total', ['start' => '_START_', 'end' => '_END_', 'total' => '_TOTAL_']),
        'infoEmpty' => __('No records found.'),
        'infoFiltered' => __('(filtered from :max)', ['max' => '_MAX_']),
        'zeroRecords' => __('No records found.'),
        'emptyTable' => __('No records found.'),
    ];
@endphp
<script type="application/json" id="datatable-language">{!! Illuminate\Support\Js::encode($datatableLanguage) !!}</script>

<div class="portal-shell d-flex align-items-start min-vh-100">
@include('partials.sidebar')

<div class="flex-grow-1 min-w-0">
@section('topbar')
    @include('partials.topbar')
@show

@isset($carousel)
    <div class="pt-5">
        @yield('carousel')
    </div>
@endisset

<div class="container-fluid pt-1 content-wrapper">
    <div class="row">
        <div @class([
            'col',
            'px-0',
            'bg-test1' => config('custom.debug_colors') ?? false,
        ])>
            @include('partials.group-tabs')
            @include('partials.alerts')
            @yield('contenido')
            @auth
                <div hidden data-push-sync data-url="{{ route('push-subscriptions.store', absolute: false) }}" data-token="{{ csrf_token() }}" data-user="{{ auth()->id() }}"></div>
            @endauth
        </div>
    </div>

</div>

</div>
</div>

{{-- Textos que el lector de códigos muestra según el motivo por el que falla la cámara. --}}
<div id="camera-messages" hidden
    data-failed="@lang('The camera could not be opened.')"
    data-discard="@lang('Discard photo')"
    data-insecure="@lang('The camera only works on a secure connection (HTTPS) or on localhost.')"
    data-denied="@lang('Camera permission is blocked: allow it in the site settings of your browser and try again.')"
    data-busy="@lang('Another app is using the camera. Close it and try again.')"
    data-not-found="@lang('No camera was found on this device.')"></div>

@include('partials.bottombar')
@include('partials.form-modal')
@include('partials.confirm-modal')
@include('partials.loader')
@endsection
