@extends('layouts.home')

@section('contenido')
    <div class="container py-4 py-md-5">
        <div class="row justify-content-center">
            <div class="col-12 col-lg-10 col-xl-8">
                <h1 class="h3 fw-semibold mb-4">@lang('Requests')</h1>

                <div class="card bg-surface border-0 shadow-sm rounded-4">
                    <div class="card-body text-center px-3 py-5 px-md-5">
                        <div class="d-inline-flex bg-primary-subtle text-primary rounded-circle p-4 mb-4">
                            <i class="fa-solid fa-screwdriver-wrench fa-2x fa-fw"></i>
                        </div>
                        <div class="mb-3">
                            <span class="badge rounded-pill bg-body-secondary text-body-secondary border fw-medium px-3 py-2">
                                <i class="fa-solid fa-clock me-1"></i>@lang('In progress')
                            </span>
                        </div>
                        <h2 class="h4 fw-semibold mb-2">@lang('Under Construction')</h2>
                        <p class="text-body-secondary mb-0">@lang('This section is under construction.')</p>
                    </div>
                </div>
            </div>
        </div>
    </div>
@endsection
