@extends('layouts.main')

@push('css')
    @vite(['resources/scss/login.scss'])
@endpush

@section('content')
    <main class="login-page d-flex flex-column align-items-center justify-content-center px-3 py-4">
        <div class="login-shell w-100">
            <div class="login-card">
                <div class="px-3 px-sm-4 pt-4 text-center">
                    <a href="{{ url('/') }}" class="d-flex flex-column align-items-center gap-2" aria-label="{{ config('app.name') }}">
                        <span class="login-symbol d-flex">@include('partials.logos', ['set' => 'symbols'])</span>
                        <span class="login-wordmark d-flex">@include('partials.logos', ['set' => 'wordmarks'])</span>
                    </a>
                    <h1 class="login-title mt-3 mb-0">@lang('Welcome to :app', ['app' => config('app.name')])</h1>
                </div>
                <div class="p-3 p-sm-4">
                    @if (session('error'))
                        <div class="alert alert-danger py-2 px-3 small mb-3">{{ session('error') }}</div>
                    @endif
                    @if ($errors->any())
                        <div class="alert alert-danger py-2 px-3 small mb-3">
                            @foreach ($errors->all() as $error)
                                <div>{{ $error }}</div>
                            @endforeach
                        </div>
                    @endif

                    <form method="post" action="{{ route('login.post') }}" class="mb-3">
                        @csrf
                        <div class="mb-3">
                            <label class="form-label" for="login">@lang('Username or email')</label>
                            <input type="text" class="form-control" id="login" name="login" value="{{ old('login') }}" maxlength="255" autocomplete="username" autocapitalize="none" spellcheck="false" required autofocus>
                        </div>
                        <div class="mb-3">
                            <label class="form-label" for="password">@lang('Password')</label>
                            <input type="password" class="form-control" id="password" name="password" autocomplete="current-password" required>
                        </div>
                        <div class="d-grid">
                            <button type="submit" class="btn btn-primary portal-icon-btn">@lang('Sign in')</button>
                        </div>
                    </form>

                    <div class="login-muted text-center small mb-3">@lang('or')</div>

                    <div class="mb-3 text-center">
                        <a href="{{ route('auth.microsoft.redirect') }}"
                            class="btn btn-microsoft w-100 d-flex align-items-center justify-content-center">
                            <svg class="me-2" xmlns="http://www.w3.org/2000/svg" width="20" height="20" viewBox="0 0 23 23">
                                <path fill="#f35325" d="M1 1h10v10H1z" />
                                <path fill="#81bc06" d="M12 1h10v10H12z" />
                                <path fill="#05a6f0" d="M1 12h10v10H1z" />
                                <path fill="#ffba08" d="M12 12h10v10H12z" />
                            </svg>
                            <span>@lang('Sign in with Microsoft')</span>
                        </a>
                        <span class="login-muted d-block mt-2">@lang('Exclusive access for company employees')</span>
                    </div>

                    <div class="text-center d-none" data-passkey data-options="{{ route('passkey.login-options', absolute: false) }}"
                        data-url="{{ route('passkey.login', absolute: false) }}" data-token="{{ csrf_token() }}"
                        data-failed="@lang('Could not sign in with your device.')">
                        <button type="button" class="btn btn-passkey" data-passkey-login
                            aria-label="@lang('Sign in with Face ID or fingerprint')" title="@lang('Sign in with Face ID or fingerprint')">
                            <i class="fa-solid fa-fingerprint"></i>
                        </button>
                        <span class="login-muted d-block mt-2">@lang('Face ID or fingerprint')</span>
                        <div class="alert alert-danger py-2 px-3 small mt-2 mb-0 d-none" role="alert" data-passkey-error></div>
                    </div>
                </div>
            </div>
        </div>

        @env('local')
            <div class="login-shell login-dev w-100 mt-3 p-3">
                <div class="login-muted text-center mb-2">
                    <i class="fa-solid fa-code me-1"></i>@lang('Development access')
                </div>
                <div class="d-flex flex-wrap justify-content-center gap-2">
                    <x-dynamic-component component="login-link" email="admin@example.com" label="Login as admin" class="btn rounded-pill px-3" />
                    <x-dynamic-component component="login-link" email="user@example.com" label="Login as user" class="btn rounded-pill px-3" />
                </div>
            </div>
        @endenv
    </main>
@endsection
