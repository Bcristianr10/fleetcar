@extends('layouts.main')

@push('css')
    @vite(['resources/scss/login.scss'])
@endpush

@section('content')
    <main class="login-page d-flex flex-column align-items-center justify-content-center px-3 py-4">
        <div class="login-shell w-100">
            <div class="login-card">
                <div class="px-3 px-sm-4 pt-4 text-center">
                    <a href="{{ url('/') }}" class="brand-logos-lg d-flex justify-content-center">
                        @include('partials.logos')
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

                    <div class="login-separator d-flex align-items-center gap-2 my-4">
                        <span class="login-muted text-center">@lang('or sign in with your user account')</span>
                    </div>

                    <form method="post" action="{{ route('login.post') }}">
                        @csrf

                        <div class="input-group login-field mb-3">
                            <span class="input-group-text"><i class="fa-solid fa-at"></i></span>
                            <div class="form-floating flex-grow-1">
                                <input type="email" class="form-control" name="email" id="email" value="{{ old('email') }}"
                                    inputmode="email" autocomplete="username" autocapitalize="none"
                                    placeholder="@lang('Email')" required>
                                <label for="email">@lang('Email')</label>
                            </div>
                        </div>

                        <div class="input-group login-field mb-3">
                            <span class="input-group-text"><i class="fa-solid fa-key"></i></span>
                            <div class="form-floating flex-grow-1">
                                <input type="password" class="form-control" name="password" id="password" autocomplete="current-password"
                                    placeholder="@lang('Password')" required>
                                <label for="password">@lang('Password')</label>
                            </div>
                            <button type="button" class="input-group-text toggle-password"
                                aria-label="@lang('Show password')">
                                <i class="fa-solid fa-eye"></i>
                            </button>
                        </div>

                        <button type="submit" class="btn btn-primary w-100">
                            <i class="fa-solid fa-right-to-bracket me-2"></i>@lang('Sign in to the Portal')
                        </button>
                    </form>
                </div>
            </div>
        </div>

        @env('local')
            <div class="login-shell login-dev w-100 mt-3 p-3">
                <div class="login-muted text-center mb-2">
                    <i class="fa-solid fa-code me-1"></i>@lang('Development access')
                </div>
                <div class="d-flex flex-wrap justify-content-center gap-2">
                    <x-login-link email="admin@example.com" label="Login as admin" class="btn rounded-pill px-3" />
                    <x-login-link email="user@example.com" label="Login as user" class="btn rounded-pill px-3" />
                </div>
            </div>
        @endenv
    </main>
@endsection

@push('scripts')
    <script type="module">
        // En móvil no se enfoca solo, para no abrir el teclado sobre el botón de Microsoft.
        if (window.matchMedia('(min-width: 768px)').matches) {
            $('#email').trigger('focus');
        }

        $('.toggle-password').on('click', function() {
            const input = $('#password');
            input.attr('type', input.attr('type') === 'password' ? 'text' : 'password');
            $(this).find('i').toggleClass('fa-eye fa-eye-slash');
        });
    </script>
@endpush
