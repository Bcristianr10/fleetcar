<div class="modal fade" id="confirm-modal" tabindex="-1" aria-labelledby="confirm-modal-title" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered modal-sm">
        <div class="modal-content bg-surface border-0 shadow-lg rounded-4">
            <div class="modal-body text-center p-4">
                <div class="d-inline-flex bg-danger-subtle text-danger rounded-circle p-3 mb-3">
                    <i class="fa-solid fa-triangle-exclamation fa-xl"></i>
                </div>
                <h2 class="h6 fw-semibold" id="confirm-modal-title">@lang('Are you sure?')</h2>
                <p class="text-body-secondary mb-4" data-confirm-message></p>
                <div class="text-start mb-3 d-none" data-confirm-reason-box>
                    <label class="form-label" for="confirm-reason">@lang('Reason')</label>
                    <textarea class="form-control" id="confirm-reason" rows="2" maxlength="500"></textarea>
                </div>
                <div class="d-grid gap-2">
                    <button type="button" class="btn btn-danger portal-icon-btn" data-confirm-accept></button>
                    <button type="button" class="btn btn-link portal-icon-btn" data-bs-dismiss="modal">@lang('Back')</button>
                </div>
            </div>
        </div>
    </div>
</div>
