@extends(request()->hasHeader('X-Modal') ? 'layouts.modal' : 'layouts.home')

@section('contenido')
    <div class="container-fluid px-3 px-lg-4 pb-4 {{ request()->hasHeader('X-Modal') ? '' : 'pt-4' }}">
        @include('partials.page-header', ['backUrl' => route("{$section->value}.index"), 'title' => $section->label().' · '.__('Import'), 'subtitle' => __('Save your Excel sheet as CSV with these columns.')])

        <p class="small font-monospace text-break">{{ implode(' ; ', $columns) }}</p>
        <a class="btn btn-outline-primary portal-icon-btn mb-3 d-inline-flex align-items-center gap-2" href="{{ route("{$section->value}.import.template") }}" data-no-loader>
            <i class="fa-solid fa-download"></i>@lang('Download template')
        </a>

        <form method="post" action="{{ route("{$section->value}.import.store") }}" enctype="multipart/form-data">
            @csrf
            <label class="form-label" for="file">@lang('File') (CSV)</label>
            <input type="file" class="form-control mb-3 @error('file') is-invalid @enderror" id="file" name="file" accept=".csv,.txt" required>
            <div class="d-grid d-md-flex justify-content-md-end gap-2">
                <a class="btn btn-link portal-icon-btn" data-modal-close href="{{ route("{$section->value}.index") }}">@lang('Back')</a>
                <button type="submit" class="btn btn-primary portal-icon-btn">@lang('Import')</button>
            </div>
        </form>
    </div>
@endsection
