@extends('layouts.home')

@section('contenido')
    <div class="container-fluid px-3 px-lg-4 py-4">
        @include('partials.page-header', ['title' => __('Initial load'), 'subtitle' => __('Upload the two Excel files to create equipment, historical orders and used parts.')])

        <form method="post" action="{{ route('initial-load.store') }}" enctype="multipart/form-data" data-confirm="{{ __('Load the history now?') }}" data-confirm-button="@lang('Load')">
            @csrf
            <div class="card bg-surface border rounded-4 mb-3">
                <div class="card-body row g-3">
                    @foreach ([
                        'repairs' => [__('Repair report'), __('Sheets ":sheets".', ['sheets' => 'REPARACION PTYSS, Mantenimiento'])],
                        'program' => [__('Maintenance program'), __('Sheets ":sheets".', ['sheets' => 'CONTROL'])],
                    ] as $name => [$label, $help])
                        <div class="col-12 col-lg-6">
                            <label class="form-label" for="{{ $name }}">{{ $label }} (XLSX)</label>
                            <input type="file" class="form-control @error($name) is-invalid @enderror" id="{{ $name }}" name="{{ $name }}" accept=".xlsx" required>
                            @error($name)<div class="invalid-feedback">{{ $message }}</div>@enderror
                            <div class="form-text">{{ $help }}</div>
                        </div>
                    @endforeach
                    <div class="col-12 small text-body-secondary">@lang('It can take a minute. Stock is not changed and no alerts are sent. Uploading again only adds what is new.')</div>
                </div>
            </div>
            <div class="d-grid d-md-flex justify-content-md-end">
                <button type="submit" class="btn btn-primary portal-icon-btn"><i class="fa-solid fa-file-import me-2"></i>@lang('Load')</button>
            </div>
        </form>

        @if (session('rejected'))
            <div class="card bg-surface border rounded-4 mt-3">
                <div class="card-body">
                    <h2 class="h6 fw-semibold">@lang('Rows that were not loaded') <span class="badge rounded-pill bg-warning-subtle text-warning-emphasis">{{ count(session('rejected')) }}</span></h2>
                    <ul class="list-group list-group-flush">
                        @foreach (session('rejected') as $line)
                            <li class="list-group-item bg-transparent px-0 small text-break">{{ $line }}</li>
                        @endforeach
                    </ul>
                </div>
            </div>
        @endif
    </div>
@endsection
