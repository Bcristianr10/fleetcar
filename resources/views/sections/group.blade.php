@extends('layouts.home')

@section('contenido')
    <div class="container-fluid px-3 px-lg-4 py-4">
        @include('partials.page-header', ['title' => $group->label(), 'subtitle' => $group->description()])

        <div class="row g-3">
            @foreach ($sections as $section)
                <div class="col-12 col-sm-6 col-xl-3">
                    <a href="{{ $section->url() }}" class="card portal-tile bg-surface border rounded-4 h-100 text-decoration-none">
                        <div class="card-body d-flex align-items-start gap-3">
                            <span class="d-inline-flex bg-primary-subtle text-primary rounded-3 p-3">
                                <i class="fa-solid {{ $section->icon() }} fa-lg fa-fw"></i>
                            </span>
                            <span class="min-w-0">
                                <span class="d-block h6 fw-semibold text-body mb-1">{{ $section->label() }} @include('partials.pending-badge', ['count' => $section->pendingCount(), 'class' => ''])</span>
                                <span class="d-block text-body-secondary">{{ $section->description() }}</span>
                            </span>
                        </div>
                    </a>
                </div>
            @endforeach
        </div>
    </div>
@endsection
