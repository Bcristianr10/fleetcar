@extends('layouts.home')

@section('contenido')
    <div class="container-fluid px-3 px-lg-4 py-4">
        <div class="d-print-none">@include('partials.page-header', ['title' => __('QR label')])</div>

        <div class="card bg-white text-dark border rounded-4 mx-auto text-center portal-label">
            <div class="card-body">
                <div class="small">{{ $type->label() }}</div>
                <div class="h5 text-break">{{ $title }}</div>
                <div class="d-flex justify-content-center">{!! $qr !!}</div>
                <div class="font-monospace">{{ $code }}</div>
            </div>
        </div>

        <div class="d-flex justify-content-center gap-2 mt-3 d-print-none">
            <button type="button" class="btn btn-primary portal-icon-btn" onclick="window.print()"><i class="fa-solid fa-print me-1"></i>@lang('Print')</button>
        </div>
    </div>
@endsection

@push('css')
    <style>
        .portal-label { max-width: 20rem; }
        .portal-label svg { max-width: 100%; height: auto; }
        @media print { body * { visibility: hidden; } .portal-label, .portal-label * { visibility: visible; } .portal-label { position: absolute; top: 0; left: 0; right: 0; } }
    </style>
@endpush
