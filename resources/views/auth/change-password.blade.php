@extends('layouts.main')

@push('css')
    @vite(['resources/scss/login.scss'])
@endpush

@section('content')
    <main class="login-page d-flex flex-column align-items-center justify-content-center px-3 py-4">
        <div class="login-shell w-100">
            <div class="login-card">
                <div class="px-3 px-sm-4 pt-4 text-center">
                    <span class="login-symbol d-flex justify-content-center">@include('partials.logos', ['set' => 'symbols'])</span>
                    <h1 class="login-title mt-3 mb-1">@lang('Set your password')</h1>
                    <p class="login-muted mb-0">@lang('You must set a new password before continuing.')</p>
                </div>
                <form method="post" action="{{ route('password.update') }}" class="p-3 p-sm-4">
                    @csrf
                    @method('put')
                    @if ($errors->any())
                        <div class="alert alert-danger py-2 px-3 small mb-3">
                            @foreach ($errors->all() as $error)
                                <div>{{ $error }}</div>
                            @endforeach
                        </div>
                    @endif
                    <div class="mb-3">
                        <label class="form-label" for="current_password">@lang('Current password')</label>
                        <input type="password" class="form-control" id="current_password" name="current_password" autocomplete="current-password" required autofocus>
                    </div>
                    <div class="mb-3">
                        <label class="form-label" for="password">@lang('New password')</label>
                        <input type="password" class="form-control" id="password" name="password" minlength="8" autocomplete="new-password" required>
                        <div class="form-text">@lang('At least 8 characters, with letters and numbers.')</div>
                    </div>
                    <div class="mb-3">
                        <label class="form-label" for="password_confirmation">@lang('Confirm new password')</label>
                        <input type="password" class="form-control" id="password_confirmation" name="password_confirmation" minlength="8" autocomplete="new-password" required>
                    </div>
                    <div class="d-grid gap-2">
                        <button type="submit" class="btn btn-primary portal-icon-btn">@lang('Save password')</button>
                    </div>
                </form>
                <form method="post" action="{{ route('logout') }}" class="px-3 px-sm-4 pb-3 text-center">
                    @csrf
                    <button type="submit" class="btn btn-link login-muted">@lang('Sign out')</button>
                </form>
            </div>
        </div>
    </main>
@endsection
