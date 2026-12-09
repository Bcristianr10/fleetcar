@extends(request()->hasHeader('X-Modal') ? 'layouts.modal' : 'layouts.home')

@section('contenido')
    <div class="container-fluid px-3 px-lg-4 pb-4 {{ request()->hasHeader('X-Modal') ? '' : 'pt-4' }}">
        @include('partials.page-header', ['title' => __('New transfer'), 'backUrl' => route('transfers.index')])

        <form class="row g-2 mb-3" method="get" action="{{ route('transfers.create') }}">
            <div class="col-12 col-md-4 col-lg-3">
                <label class="form-label" for="source_workshop_id">@lang('Origin')</label>
                <select class="form-select" id="source_workshop_id" name="source_workshop_id" data-autosubmit>
                    <option value="">@lang('All')</option>
                    @foreach ($workshops as $id => $text)
                        <option value="{{ $id }}" @selected($sourceId == $id)>{{ $text }}</option>
                    @endforeach
                </select>
            </div>
        </form>

        @if ($sourceId && $stocks->isEmpty())
            @include('partials.empty')
        @elseif ($sourceId)
            <form method="post" action="{{ route('transfers.store') }}">
                @csrf
                <input type="hidden" name="source_workshop_id" value="{{ $sourceId }}">

                <div class="row mb-3">
                    <div class="col-12 col-md-4 col-lg-3">
                        <label class="form-label" for="destination_workshop_id">@lang('Destination')</label>
                        <select class="form-select" id="destination_workshop_id" name="destination_workshop_id" required>
                            <option value="">@lang('Select...')</option>
                            @foreach ($workshops->except($sourceId) as $id => $text)
                                <option value="{{ $id }}" @selected(old('destination_workshop_id') == $id)>{{ $text }}</option>
                            @endforeach
                        </select>
                    </div>
                </div>

                <div data-rows>
                    @foreach (old('lines', [[]]) as $index => $line)
                        @include('transfers.line', ['index' => $index, 'line' => $line])
                    @endforeach
                </div>
                <template data-row-template>
                    @include('transfers.line', ['index' => '__INDEX__', 'line' => []])
                </template>

                <div class="d-grid d-md-flex gap-2 mt-3">
                    <button type="button" class="btn btn-outline-primary portal-icon-btn me-md-auto" data-row-add>
                        <i class="fa-solid fa-plus me-1"></i>@lang('Add line')
                    </button>
                    <a class="btn btn-link portal-icon-btn" data-modal-close href="{{ route('transfers.index') }}">@lang('Back')</a>
                    <button type="submit" class="btn btn-primary portal-icon-btn">@lang('Register transfer')</button>
                </div>
            </form>
        @endif
    </div>
@endsection
