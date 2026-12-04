@extends('layouts.main')

@section('content')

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
        ])>@yield('contenido')</div>
    </div>

</div>

{{-- <x-bottombar /> --}}
@endsection
