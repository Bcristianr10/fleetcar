@extends('layouts.home')

@section('contenido')
    <div class="container-fluid px-3 px-lg-4 py-4">
        <header class="mb-3">
            <h1 class="h4 fw-semibold mb-1">@lang('Requests')</h1>
        </header>

        <div class="card bg-body-tertiary border rounded-4">
            <div class="card-body text-center px-3 py-5">
                <div class="d-inline-flex bg-surface border shadow-sm text-primary rounded-4 p-3 mb-3">
                    <i class="fa-solid fa-clipboard-list fa-xl fa-fw"></i>
                </div>
                <div class="mb-3">
                    <span class="badge rounded-pill bg-warning-subtle text-warning-emphasis border border-warning-subtle fw-medium px-3 py-2">
                        <i class="fa-solid fa-clock me-1"></i>@lang('In progress')
                    </span>
                </div>
                <h2 class="h6 fw-semibold mb-1">@lang('Under Construction')</h2>
                <p class="text-body-secondary mb-0">@lang('This section is under construction.')</p>
            </div>
        </div>
    </div>
@endsection
