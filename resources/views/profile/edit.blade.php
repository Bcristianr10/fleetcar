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
                        <div class="col-12">
                            <div class="form-check form-switch d-flex align-items-center gap-2 py-2">
                                <input type="checkbox" class="form-check-input mt-0" role="switch" id="email_alerts" name="email_alerts" value="1" @checked($emailAlerts)>
                                <label class="form-check-label" for="email_alerts">@lang('Receive alerts by email')</label>
                            </div>
                        </div>
                        <div class="col-12 d-grid d-md-flex justify-content-md-end">
                            <button type="submit" class="btn btn-primary portal-icon-btn">@lang('Save')</button>
                        </div>
                    </div>
                </form>

                @if (config('services.webpush.public_key'))
                    <section class="card bg-surface border rounded-4 mt-3" data-push data-key="{{ config('services.webpush.public_key') }}"
                        data-url="{{ route('push-subscriptions.store', absolute: false) }}" data-token="{{ csrf_token() }}" data-user="{{ $user->id }}"
                        data-denied="@lang('Notifications are blocked for this site. Allow them in your browser settings.')" data-failed="@lang('Could not enable notifications.')"
                        data-unanswered="@lang('The browser did not show the permission request. Tap the icon next to the address, open Permissions, allow Notifications and reload.')">
                        <div class="card-body">
                            <h2 class="h6 fw-semibold"><i class="fa-solid fa-bell me-2"></i>@lang('Notifications on this device')</h2>
                            <p class="small text-body-secondary">@lang('Get alerts even when the app is closed. On iPhone, first add the app to the home screen.')</p>
                            <div class="alert alert-warning py-2 px-3 small d-none" data-push-unsupported>@lang('This browser does not support notifications.')</div>
                            <div class="alert alert-danger py-2 px-3 small d-none" role="alert" data-push-error></div>
                            <div class="d-grid d-md-flex justify-content-md-end">
                                <button type="button" class="btn btn-outline-primary portal-icon-btn d-none" data-push-enable>@lang('Enable notifications')</button>
                                <button type="button" class="btn btn-outline-danger portal-icon-btn d-none" data-push-disable>@lang('Disable notifications')</button>
                            </div>
                        </div>
                    </section>
                @endif

                <section class="card bg-surface border rounded-4 mt-3" data-passkey
                    data-options="{{ route('passkey.registration-options', absolute: false) }}" data-url="{{ route('passkey.store', absolute: false) }}"
                    data-token="{{ csrf_token() }}" data-default-name="@lang('My device')"
                    data-failed="@lang('Could not create the access key.')" data-exists="@lang('This device already has an access key.')">
                    <div class="card-body">
                        <h2 class="h6 fw-semibold"><i class="fa-solid fa-fingerprint me-2"></i>@lang('Access keys')</h2>
                        <p class="small text-body-secondary">@lang('Sign in with Face ID or fingerprint, without Microsoft. Create one on each device you use.')</p>

                        @foreach ($passkeys as $passkey)
                            <div class="d-flex align-items-center gap-2 border-bottom py-2">
                                <div class="me-auto min-w-0">
                                    <div class="fw-semibold text-break">{{ $passkey->name }}</div>
                                    <div class="small text-body-secondary">@lang('Last used: :date', ['date' => $passkey->last_used_at?->diffForHumans() ?? __('Never')])</div>
                                </div>
                                <button type="button" class="btn portal-action portal-action-danger" data-passkey-delete="{{ route('passkey.destroy', $passkey, false) }}"
                                    aria-label="@lang('Delete') {{ $passkey->name }}" title="@lang('Delete')">
                                    <i class="fa-solid fa-trash"></i>
                                </button>
                            </div>
                        @endforeach

                        <label class="form-label mt-3" for="passkey-name">@lang('Device name')</label>
                        <input type="text" class="form-control mb-2" id="passkey-name" maxlength="255" data-passkey-name placeholder="@lang('My device')">
                        <div class="alert alert-danger py-2 px-3 small d-none" role="alert" data-passkey-error></div>
                        <div class="d-grid d-md-flex justify-content-md-end">
                            <button type="button" class="btn btn-outline-primary portal-icon-btn" data-passkey-register>@lang('Create access key')</button>
                        </div>
                    </div>
                </section>
            </div>
        </div>
    </div>
@endsection
