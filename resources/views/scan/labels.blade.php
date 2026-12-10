@extends('layouts.home')

@section('contenido')
    <div class="container-fluid px-3 px-lg-4 py-4">
        <div class="d-print-none">
            @include('partials.page-header', ['title' => __('QR labels'), 'backUrl' => route('receipts.index'), 'subtitle' => __('Receipt #:id', ['id' => $receipt->id])])
            <button type="button" class="btn btn-primary portal-icon-btn mb-3" onclick="window.print()"><i class="fa-solid fa-print me-1"></i>@lang('Print')</button>
        </div>

        <div class="row g-2 portal-labels">
            @foreach ($labels as $label)
                <div class="col-6 col-md-4 col-xl-3">
                    <div class="card bg-white text-dark border rounded-4 text-center h-100">
                        <div class="card-body p-2">
                            <div class="small fw-semibold text-break">{{ $label['title'] }}</div>
                            <div class="d-flex justify-content-center">{!! $label['qr'] !!}</div>
                            <div class="font-monospace small">{{ $label['code'] }}</div>
                        </div>
                    </div>
                </div>
            @endforeach
        </div>
    </div>
@endsection

@push('css')
    <style>
        .portal-labels svg { max-width: 100%; height: auto; }
        @media print {
            body * { visibility: hidden; }
            .portal-labels, .portal-labels * { visibility: visible; }
            .portal-labels { position: absolute; top: 0; left: 0; right: 0; }
            .portal-labels > div { width: 33.33%; break-inside: avoid; }
        }
    </style>
@endpush
