<div id="page-loader" class="portal-loader d-none" role="status" aria-live="polite"
    data-saving="{{ __('Saving…') }}" data-processing="{{ __('Processing…') }}" data-searching="{{ __('Searching…') }}">
    <div class="portal-loader-card card bg-surface border rounded-4 shadow-lg w-100">
        <div class="card-body text-center p-4">
            <img src="{{ asset('images/loader-truck.svg') }}" class="portal-loader-art img-fluid mb-3" alt="">
            <p class="h5 fw-semibold mb-1" data-loader-message data-default="{{ __('Loading...') }}">@lang('Loading...')</p>
            <p class="small text-body-secondary mb-3">@lang('Please wait a moment.')</p>
            <div class="portal-loader-bar rounded-pill" aria-hidden="true"></div>
        </div>
    </div>
</div>
