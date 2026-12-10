@extends(request()->hasHeader('X-Modal') ? 'layouts.modal' : 'layouts.home')

@section('contenido')
    <div class="container-fluid px-3 px-lg-4 pb-4 {{ request()->hasHeader('X-Modal') ? '' : 'pt-4' }}">
        @include('partials.page-header', ['title' => __('Send test notification'), 'backUrl' => route('notification-templates.index')])

        <form method="post" action="{{ route('notification-templates.test.send') }}">
            @csrf
            <div class="row g-3 mb-3">
                <div class="col-12 col-lg-6">
                    <label class="form-label" for="user_id">@lang('Recipient')</label>
                    <select class="form-select" id="user_id" name="user_id" required>
                        @foreach ($users as $id => $name)
                            <option value="{{ $id }}" @selected((int) old('user_id', auth()->id()) === $id)>{{ $name }}</option>
                        @endforeach
                    </select>
                </div>
                <div class="col-12 col-lg-6">
                    <label class="form-label" for="title">@lang('Title')</label>
                    <input type="text" class="form-control" id="title" name="title" maxlength="100" value="{{ old('title', __('Test notification')) }}" required>
                </div>
                <div class="col-12">
                    <label class="form-label" for="body">@lang('Message')</label>
                    <textarea class="form-control" id="body" name="body" rows="3" maxlength="300" required>{{ old('body') }}</textarea>
                </div>
                <div class="col-12">
                    <span class="form-label d-block">@lang('Channels')</span>
                    @foreach ($channels as $value => $label)
                        <label class="form-check d-flex align-items-center gap-2 portal-icon-btn">
                            <input type="checkbox" class="form-check-input m-0" name="channels[]" value="{{ $value }}" @checked(in_array($value, old('channels', ['app', 'push'])))>
                            <span>{{ $label }}</span>
                        </label>
                    @endforeach
                </div>
            </div>

            <div class="d-grid d-md-flex justify-content-md-end gap-2">
                <a class="btn btn-link portal-icon-btn" data-modal-close href="{{ route('notification-templates.index') }}">@lang('Back')</a>
                <button type="submit" class="btn btn-primary portal-icon-btn"><i class="fa-solid fa-paper-plane me-1"></i>@lang('Send')</button>
            </div>
        </form>
    </div>
@endsection
