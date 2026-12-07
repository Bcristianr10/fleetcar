@extends(request()->hasHeader('X-Modal') ? 'layouts.modal' : 'layouts.home')

@section('contenido')
    <div class="container-fluid px-3 px-lg-4 pb-4 {{ request()->hasHeader('X-Modal') ? '' : 'pt-4' }}">
        @include('partials.page-header', ['title' => __('My profile'), 'subtitle' => __('Your name and preferences.')])

        <div class="row">
            <div class="col-12 col-lg-8 col-xl-6">
                <form method="post" action="{{ route('profile.update') }}" class="card bg-surface border rounded-4">
                    @csrf
                    @method('put')
                    <div class="card-body row g-3">
                        <div class="col-12">
                            <label class="form-label" for="name">@lang('Name')</label>
                            <input type="text" class="form-control @error('name') is-invalid @enderror" id="name" name="name"
                                value="{{ old('name', $user->name) }}" maxlength="255" autocomplete="name" required>
                        </div>
                        <div class="col-12">
                            <label class="form-label" for="email">@lang('Email')</label>
                            <input type="email" class="form-control" id="email" value="{{ $user->email }}" disabled>
                        </div>
                        <div class="col-12">
                            <label class="form-label" for="locale">@lang('Language')</label>
                            <select class="form-select @error('locale') is-invalid @enderror" id="locale" name="locale" required>
                                @foreach (\App\Enums\LocaleEnum::cases() as $locale)
                                    <option value="{{ $locale->value }}" @selected(old('locale', app()->getLocale()) === $locale->value)>{{ $locale->label() }}</option>
                                @endforeach
                            </select>
                        </div>
                        <div class="col-12 d-grid d-md-flex justify-content-md-end">
                            <button type="submit" class="btn btn-primary portal-icon-btn">@lang('Save')</button>
                        </div>
                    </div>
                </form>
            </div>
        </div>
    </div>
@endsection
