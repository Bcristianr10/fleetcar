@extends(request()->hasHeader('X-Modal') ? 'layouts.modal' : 'layouts.home')

@section('contenido')
    <div class="container-fluid px-3 px-lg-4 pb-4 {{ request()->hasHeader('X-Modal') ? '' : 'pt-4' }}">
        <div class="d-print-none">@include('partials.page-header', ['title' => __('Labels'), 'backUrl' => url()->previous(route('inventory.index'))])</div>

        <div class="row g-3 justify-content-center">
            <style>
                .portal-label svg { max-width: 100%; height: auto; }
                .portal-barcode { max-width: 16rem; }
                @media print {
                    body * { visibility: hidden; }
                    body[data-printing="qr"] [data-label="qr"], body[data-printing="qr"] [data-label="qr"] *,
                    body[data-printing="barcode"] [data-label="barcode"], body[data-printing="barcode"] [data-label="barcode"] * { visibility: visible; }
                    body[data-printing="qr"] [data-label="qr"], body[data-printing="barcode"] [data-label="barcode"] { position: fixed; top: 0; left: 0; right: 0; max-width: 20rem; }
                }
            </style>
            <div class="col-12 col-md-6 col-lg-4">
                <div class="card bg-white text-dark border rounded-4 text-center portal-label" data-label="qr">
                    <div class="card-body">
                        <div class="small">{{ $type->label() }} · QR</div>
                        <div class="h5 text-break">{{ $title }}</div>
                        <div class="d-flex justify-content-center">{!! $qr !!}</div>
                        <div class="font-monospace">{{ $code }}</div>
                    </div>
                </div>
                <button type="button" class="btn btn-primary portal-icon-btn w-100 mt-2 d-print-none" onclick="document.body.dataset.printing = 'qr'; window.print();"><i class="fa-solid fa-print me-1"></i>@lang('Print QR')</button>
            </div>

            @if ($barcode)
                <div class="col-12 col-md-6 col-lg-4">
                    <div class="card bg-white text-dark border rounded-4 text-center portal-label" data-label="barcode">
                        <div class="card-body">
                            <div class="small">{{ $type->label() }} · EAN-13</div>
                            <div class="h5 text-break">{{ $title }}</div>
                            <div class="portal-barcode mx-auto">{!! $barcode !!}</div>
                        </div>
                    </div>
                    <button type="button" class="btn btn-primary portal-icon-btn w-100 mt-2 d-print-none" onclick="document.body.dataset.printing = 'barcode'; window.print();"><i class="fa-solid fa-print me-1"></i>@lang('Print barcode')</button>
                </div>
            @endif
        </div>
    </div>
@endsection
