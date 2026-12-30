@extends('layouts.main')

@push('css')
    @vite(['resources/scss/login.scss'])
@endpush

@section('content')
    @php($redirectUri = request()->query('redirect_uri', $client->redirect_uris[0] ?? null))
    <main class="login-page d-flex flex-column align-items-center justify-content-center px-3 py-4">
        <div class="login-shell w-100">
            <div class="login-card">
                <div class="px-3 px-sm-4 pt-4 text-center">
                    <span class="login-symbol d-flex justify-content-center">@include('partials.logos', ['set' => 'symbols'])</span>
                    <h1 class="login-title mt-3 mb-1">@lang('Authorize :name', ['name' => $client->name])</h1>
                    <p class="login-muted small mb-0">@lang('Only authorize applications you trust.')</p>
                </div>

                <div class="p-3 p-sm-4">
                    <div class="bg-body-tertiary border rounded-3 p-3 mb-3">
                        <div class="small text-body-secondary">@lang('Logged in as:')</div>
                        <div class="fw-semibold text-break"><i class="fa-solid fa-user me-2"></i>{{ $user->email }}</div>
                    </div>

                    @if (count($scopes) > 0)
                        <h2 class="h6 fw-semibold mb-2">@lang('This application will be able to:')</h2>
                        <ul class="list-unstyled mb-3">
                            @foreach ($scopes as $scope)
                                <li class="d-flex align-items-start gap-2 mb-2">
                                    <i class="fa-solid fa-circle-check text-success mt-1"></i>
                                    <span>{{ __($scope->description) }}</span>
                                </li>
                            @endforeach
                        </ul>
                    @endif

                    @if ($redirectUri)
                        <p class="small text-body-secondary text-break mb-3">
                            <i class="fa-solid fa-arrow-right-to-bracket me-1"></i>@lang('You will be redirected to :uri', ['uri' => $redirectUri])
                        </p>
                    @endif

                    <div class="d-grid gap-2 d-sm-flex">
                        <form method="POST" action="{{ route('passport.authorizations.deny') }}" class="flex-sm-fill" data-authorize-deny>
                            @csrf
                            @method('DELETE')
                            <input type="hidden" name="state" value="">
                            <input type="hidden" name="client_id" value="{{ $client->id }}">
                            <input type="hidden" name="auth_token" value="{{ $authToken }}">
                            <button type="submit" class="btn btn-outline-secondary w-100">
                                <i class="fa-solid fa-xmark me-1"></i>@lang('Cancel')
                            </button>
                        </form>

                        <form method="POST" action="{{ route('passport.authorizations.approve') }}" class="flex-sm-fill" data-authorize-approve>
                            @csrf
                            <input type="hidden" name="state" value="">
                            <input type="hidden" name="client_id" value="{{ $client->id }}">
                            <input type="hidden" name="auth_token" value="{{ $authToken }}">
                            <button type="submit" class="btn btn-primary w-100" data-label="@lang('Authorizing...')">
                                <i class="fa-solid fa-check me-1"></i><span>@lang('Authorize')</span>
                            </button>
                        </form>
                    </div>
                </div>
            </div>
        </div>
    </main>
@endsection

@push('scripts')
    <script>
        // Evita el doble envío mientras se procesa la autorización.
        jQuery(function ($) {
            $('[data-authorize-approve]').on('submit', function () {
                const $button = $(this).find('button[type="submit"]');

                $button.prop('disabled', true).find('span').text($button.data('label'));
            });
        });
    </script>
@endpush
