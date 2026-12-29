@extends('layouts.home')

@php
    $texts = [
        'online' => __('Online'),
        'offline' => __('Offline'),
        'never' => __('Connect once to download your data.'),
        'updated' => __('Data updated: :date'),
        'noWorkshop' => __('You have no workshop assigned. Ask the office.'),
        'signIn' => __('Sign in again to synchronize.'),
        'failed' => __('Something went wrong. Please try again.'),
        'saved' => __('Saved on the phone.'),
        'busy' => [
            'saving' => __('Saving: :action…'),
            'sending' => __('Sending: :action…'),
            'sync' => __('Synchronizing…'),
            'location' => __('Getting your location…'),
            'photo' => __('Processing the photo…'),
        ],
        'lower' => __('Unusual reading. It is saved and an approver is notified.'),
        'record' => __('Record reading'),
        'currentHoursEngine' => __('Engine hours'),
        'needReading' => __('Enter the kilometers or the hours.'),
        'currentKm' => __('Current km'),
        'currentHours' => __('Current hours'),
        'needChecklist' => __('Complete the checklist first.'),
        'awaitingSupervisor' => __('Waiting for the supervisor to approve this order.'),
        'suggestedParts' => __('Suggested parts'),
        'needTasks' => __('Mark every task as done before finishing.'),
        'tasks' => __('Tasks'),
        'takeOver' => __('Take over'),
        'inUseBy' => __('In use by :names'),
        'startedBy' => __('Started by :name'),
        'withTeam' => __('With :names'),
        'requestJoin' => __('Request to join'),
        'requestPending' => __('Request pending approval'),
        'requestRejected' => __('Request rejected'),
        'taskDone' => __('Done'),
        'doneBy' => __('Done by :name'),
        'selectMechanic' => __('Select mechanic'),
        'needPhotos' => __('Add at least :count photos before closing.'),
        'needSignature' => __('Draw the signature.'),
        'discard' => __('Discard photo'),
        'deletePhoto' => __('Delete photo'),
        'evidenceTypes' => collect(\App\Enums\EvidenceTypeEnum::cases())->mapWithKeys(fn ($type) => [$type->value => $type->label()]),
        'held' => __(':count actions are waiting for the office to resolve a conflict.'),
        'readPlate' => __('Read plate or code'),
        'readingPlate' => __('Reading the plate…'),
        'plateNotFound' => __('No vehicle matches what was read. Correct the text in the search box.'),
        'plateFailed' => __('The text could not be read. Type the plate or code.'),
        'cameraFailed' => __('The camera could not be opened.'),
        'codeNotAvailable' => __('That code does not match any available record.'),
        'signatureRequired' => __('The signature is required to close the order.'),
        'voidRequested' => __('Void requested'),
        'photoFailed' => __('The image is not valid.'),
        'outside' => __('You are :meters m from the workshop.'),
        'photos' => __('Photos'),
        'checklist' => __('Checklist'),
        'signature' => __('Signature'),
        'results' => collect(\App\Enums\ChecklistResultEnum::cases())->mapWithKeys(fn ($result) => [$result->value => $result->label()]),
        'newService' => __('New service'),
        'warranty' => __('Under warranty'),
        'rescue' => __('Roadside rescue'),
        'needPhotoTypes' => __('A roadside rescue is missing these photos: :types.'),
        'warrantyApproved' => __('In-house work approved by a supervisor.'),
        'warrantyPending' => __('In-house work is waiting for approval.'),
        'warrantyNeedsApproval' => __('Working in-house needs a supervisor approval.'),
        'finishConfirm' => __('Finish this repair?'),
        'estimated' => __('Estimated: :minutes min'),
        'selectJob' => __('Select at least one job.'),
        'ATTACH_GENERATOR' => __('Associate generator'),
        'DETACH_GENERATOR' => __('Separate generator'),
        'ATTACH_CHASSIS' => __('Associate chassis'),
        'DETACH_CHASSIS' => __('Separate chassis'),
        'ATTACH_GENERATOR' => __('Associate generator'),
        'DETACH_GENERATOR' => __('Separate generator'),
        'ATTACH_CHASSIS' => __('Associate chassis'),
        'DETACH_CHASSIS' => __('Separate chassis'),
        'linkNone' => __('There is no equipment available for this action.'),
        'types' => collect(\App\Enums\OfflineOperationTypeEnum::cases())->mapWithKeys(fn ($type) => [$type->value => $type->label()]),
        'orderStatuses' => collect(\App\Enums\ServiceOrderStatusEnum::cases())->mapWithKeys(fn ($status) => [$status->value => $status->label()])->put('FINISHED', __('Finished')),
        'pending' => __('Pending'),
        'needPhotoFile' => __('Add at least one photo.'),
        'awaitingApproval' => __('Pending approval'),
        'rejected' => __('Rejected'),
        'empty' => __('No records found.'),
        'statuses' => collect(\App\Enums\OfflineOperationStatusEnum::cases())->mapWithKeys(fn ($status) => [$status->value => $status->label()]),
    ];
@endphp

@section('contenido')
    <div class="container-fluid px-3 px-lg-4 py-4" id="field-app" data-user="{{ auth()->id() }}" data-locale="{{ app()->getLocale() }}" data-currency="{{ \App\Models\SystemSetting::currencySymbol() }}"
        data-url="{{ route('field.index', absolute: false) }}" data-data-url="{{ route('field.data', absolute: false) }}"
        data-ocr-url="{{ asset('ocr') }}" data-sync-url="{{ route('field.sync', absolute: false) }}" data-texts="{{ json_encode($texts) }}">
        @include('partials.page-header', ['title' => __('Start work')])

        <div class="d-flex align-items-center gap-2 mb-3">
            <span class="badge rounded-pill" data-connection role="status"></span>
            <span class="small text-body-secondary me-auto" data-updated></span>
            <button type="button" class="btn btn-sm btn-link text-body-secondary portal-icon-btn" data-sync
                aria-label="@lang('Synchronize')" title="@lang('Synchronize')">
                <i class="fa-solid fa-rotate"></i>
            </button>
        </div>
        <div class="alert alert-warning d-none" role="alert" data-notice></div>

        <section data-conflict-section class="mb-4 d-none">
            <h2 class="h6 fw-semibold text-warning-emphasis"><i class="fa-solid fa-triangle-exclamation me-1"></i>@lang('Conflicts')</h2>
            <p class="small text-body-secondary mb-2">@lang('These actions are waiting for review.')</p>
            <ul class="list-group" data-conflicts></ul>
        </section>

        <section data-vehicle-section class="mb-4 d-none">
            <h2 class="h6 fw-semibold">@lang('Vehicles')</h2>
            <button type="button" class="btn btn-primary portal-icon-btn w-100 mb-3" data-quick-reading><i class="fa-solid fa-gauge-high me-1"></i>@lang('Record reading')</button>
            <div data-scan-area></div>
            <div class="input-group mb-2">
                <input type="search" class="form-control" placeholder="@lang('Search by plate')" aria-label="@lang('Search by plate')"
                    autocapitalize="characters" autocomplete="off" data-search>
                <button type="button" class="btn btn-outline-primary portal-icon-btn" data-field-scan="vehicle" aria-label="@lang('Scan')" title="@lang('Scan')"><i class="fa-solid fa-qrcode"></i></button>
            </div>
            <div class="small text-body-secondary mb-1 d-none" data-recent-label>@lang('Recent vehicles')</div>
            <div class="list-group" data-vehicles></div>
        </section>

        <section data-order-section class="d-none">
            <h2 class="h6 fw-semibold">@lang('Open orders')</h2>
            <div class="row g-2" data-orders></div>
        </section>

        <section data-workshop-section class="d-none mt-3">
            <h2 class="h6 fw-semibold">@lang('Active orders in the workshop')</h2>
            <ul class="list-group" data-workshop-orders></ul>
        </section>
    </div>

    <div class="modal fade" id="mileage-modal" tabindex="-1" aria-labelledby="mileage-title" aria-hidden="true">
        <div class="modal-dialog modal-fullscreen-sm-down modal-dialog-scrollable">
            <form class="modal-content bg-surface" data-mileage-form>
                <div class="modal-header">
                    <h2 class="modal-title h6 fw-semibold" id="mileage-title">@lang('Record reading')</h2>
                    <button type="button" class="btn-close portal-icon-btn" data-bs-dismiss="modal" aria-label="@lang('Close')"></button>
                </div>
                <div class="modal-body">
                    <label class="form-label" for="reading-vehicle">@lang('Plate')</label>
                    <select class="form-select mb-3" id="reading-vehicle" name="vehicle_id" required></select>
                    <div data-km-box>
                        <label class="form-label" for="km" data-meter-label>@lang('Current km')</label>
                        <input type="number" inputmode="numeric" min="0" step="1" class="form-control mb-3" id="km" name="km">
                    </div>
                    <div data-hours-box>
                        <label class="form-label" for="reading-hours">@lang('Engine hours')</label>
                        <input type="number" inputmode="decimal" min="0" step="0.1" class="form-control mb-3" id="reading-hours" name="hours">
                    </div>
                    <div class="alert alert-warning d-none mb-3" data-anomaly>@lang('Unusual reading. It is saved and an approver is notified.')</div>
                    <label class="form-label" for="justification">@lang('Justification') (@lang('optional'))</label>
                    <textarea class="form-control" id="justification" name="justification" rows="2" maxlength="500"></textarea>
                    <div class="form-label mt-3">@lang('Dashboard photo') (@lang('optional'))</div>
                    <x-photo-field name="photo" class="mb-3" />
                    <div class="alert alert-danger d-none mb-0" data-form-error></div>
                </div>
                <div class="modal-footer d-grid">
                    <button type="submit" class="btn btn-primary portal-icon-btn">@lang('Save')</button>
                </div>
            </form>
        </div>
    </div>

    <div class="modal fade" id="service-modal" tabindex="-1" aria-labelledby="service-title" aria-hidden="true">
        <div class="modal-dialog modal-fullscreen-sm-down modal-dialog-scrollable">
            <form class="modal-content bg-surface" data-service-form>
                <div class="modal-header">
                    <h2 class="modal-title h6 fw-semibold" id="service-title">@lang('New service') <span data-plate></span></h2>
                    <button type="button" class="btn-close portal-icon-btn" data-bs-dismiss="modal" aria-label="@lang('Close')"></button>
                </div>
                <div class="modal-body">
                    <div class="alert alert-warning d-none" data-warranty-notice>
                        <strong><i class="fa-solid fa-shield-halved me-1"></i>@lang('This equipment has factory warranty.')</strong>
                        <div class="small" data-warranty-state></div>
                    </div>
                    <div class="btn-group w-100 mb-3 d-none" role="group" aria-label="@lang('Warranty')" data-warranty-choice>
                        <input type="radio" class="btn-check" name="route" id="route-agency" value="agency" autocomplete="off">
                        <label class="btn btn-outline-primary portal-icon-btn" for="route-agency">@lang('Send to agency')</label>
                        <input type="radio" class="btn-check" name="route" id="route-internal" value="internal" autocomplete="off">
                        <label class="btn btn-outline-primary portal-icon-btn" for="route-internal">@lang('Work in-house')</label>
                    </div>
                    <div class="alert alert-danger d-none" data-service-error></div>
                    <input type="hidden" name="vehicle_id">

                    <fieldset data-service-fields class="border-0 p-0 m-0">
                    <label class="form-label" for="service-type">@lang('Type')</label>
                    <select class="form-select mb-3" id="service-type" name="type" required>
                        @foreach (\App\Enums\ServiceRequestTypeEnum::cases() as $type)
                            <option value="{{ $type->value }}">{{ $type->label() }}</option>
                        @endforeach
                    </select>
                    <div class="d-none mb-3" data-link-box>
                        <label class="form-label" for="service-linked">@lang('Equipment')</label>
                        <select class="form-select" id="service-linked" name="linked_vehicle_id" disabled></select>
                    </div>
                    <div data-meter>
                    <label class="form-label" for="service-km" data-meter-label>@lang('Current km')</label>
                    <input type="number" inputmode="numeric" min="0" step="1" class="form-control mb-3" id="service-km" name="km" required>
                    <div class="alert alert-warning d-none mt-3 mb-0" data-anomaly>@lang('Unusual reading. It is saved and an approver is notified.')</div>
                    <label class="form-label mt-3" for="service-justification">@lang('Justification') (@lang('optional'))</label>
                    <textarea class="form-control" id="service-justification" name="justification" rows="2" maxlength="500"></textarea>
                    <div class="form-label mt-3">@lang('Odometer photo')</div>
                    <x-photo-field name="photo" required class="mb-3" />
                    </div>

                    <fieldset data-internal>
                        <label class="form-label" for="service-workshop">@lang('Workshop')</label>
                        <select class="form-select mb-3" id="service-workshop" name="workshop_id" required></select>
                        <label class="form-check portal-icon-btn d-flex align-items-center gap-2 mb-3 ps-0">
                            <input type="checkbox" class="form-check-input m-0" name="rescue" value="1">
                            <span><i class="fa-solid fa-road me-1"></i>@lang('Roadside rescue (outside the workshop)')</span>
                        </label>
                        <div data-package-area class="d-none">
                            <label class="form-label" for="service-package">@lang('Service package')</label>
                            <select class="form-select mb-3" id="service-package" name="service_package_id" data-package></select>
                        </div>
                        <div class="form-label">@lang('Jobs')</div>
                        <div class="list-group" data-jobs></div>
                    </fieldset>

                    <fieldset data-external class="d-none" disabled>
                        <label class="form-label" for="agency">@lang('Agency')</label>
                        <input type="text" class="form-control mb-3" id="agency" name="agency" maxlength="150" required>
                        <label class="form-label" for="service-date">@lang('Date')</label>
                        <input type="date" class="form-control mb-3" id="service-date" name="date" required>
                        <label class="form-label" for="cost">@lang('Cost') ({{ \App\Models\SystemSetting::currencySymbol() }})</label>
                        <input type="number" inputmode="decimal" min="0" step="0.01" class="form-control mb-3" id="cost" name="cost">
                        <label class="form-label" for="details">@lang('Detail')</label>
                        <textarea class="form-control" id="details" name="details" rows="3" maxlength="5000"></textarea>
                    </fieldset>
                    </fieldset>
                    <fieldset data-warranty-request class="border-0 p-0 m-0 d-none" disabled>
                        <label class="form-label" for="warranty-reason">@lang('Why do it in-house?')</label>
                        <textarea class="form-control" id="warranty-reason" name="reason" rows="3" maxlength="500" required></textarea>
                    </fieldset>
                </div>
                <div class="modal-footer d-grid">
                    <button type="submit" class="btn btn-primary portal-icon-btn">@lang('Save')</button>
                </div>
            </form>
        </div>
    </div>

    <div class="modal fade" id="close-modal" tabindex="-1" aria-labelledby="close-title" aria-hidden="true">
        <div class="modal-dialog modal-dialog-centered">
            <form class="modal-content bg-surface" data-close-form>
                <div class="modal-header">
                    <h2 class="modal-title h6 fw-semibold" id="close-title">@lang('Close order')</h2>
                    <button type="button" class="btn-close portal-icon-btn" data-bs-dismiss="modal" aria-label="@lang('Close')"></button>
                </div>
                <div class="modal-body">
                    <input type="hidden" name="order_uuid">
                    <label class="form-label" for="delivered-to">@lang('Delivered to (optional)')</label>
                    <input type="text" class="form-control" id="delivered-to" name="delivered_to" maxlength="150" autocomplete="off">
                </div>
                <div class="modal-footer d-grid">
                    <button type="submit" class="btn btn-primary portal-icon-btn">@lang('Close order')</button>
                </div>
            </form>
        </div>
    </div>

    <div class="modal fade" id="purchase-modal" tabindex="-1" aria-labelledby="purchase-title" aria-hidden="true">
        <div class="modal-dialog modal-fullscreen-sm-down modal-dialog-scrollable">
            <form class="modal-content bg-surface" data-purchase-form>
                <div class="modal-header">
                    <h2 class="modal-title h6 fw-semibold" id="purchase-title">@lang('Emergency purchase')</h2>
                    <button type="button" class="btn-close portal-icon-btn" data-bs-dismiss="modal" aria-label="@lang('Close')"></button>
                </div>
                <div class="modal-body">
                    <input type="hidden" name="order_uuid">
                    <div class="list-group mb-3" data-purchase-list></div>
                    <div class="btn-group w-100 mb-3" role="group" aria-label="@lang('Emergency purchase')" data-purchase-modes>
                        <button type="button" class="btn btn-primary portal-icon-btn" data-purchase-mode="now"><i class="fa-solid fa-cash-register me-1"></i>@lang('Buy now (petty cash)')</button>
                        <button type="button" class="btn btn-outline-primary portal-icon-btn" data-purchase-mode="request"><i class="fa-solid fa-clipboard-check me-1"></i>@lang('Request approval')</button>
                    </div>
                    <fieldset class="border-0 p-0 m-0" data-purchase-now>
                        <p class="small text-body-secondary">@lang('Cash purchase: the stock enters right away and a supervisor reviews it afterwards.')</p>
                        <label class="form-label" for="now-supplier">@lang('Supplier')</label>
                        <select class="form-select mb-3" id="now-supplier" name="supplier_id" required></select>
                        <label class="form-label" for="now-item">@lang('Item')</label>
                        <select class="form-select mb-3" id="now-item" name="item_id" required></select>
                        <label class="form-label" for="now-quantity">@lang('Quantity')</label>
                        <input type="number" inputmode="decimal" min="0.001" step="0.001" class="form-control mb-3" id="now-quantity" name="quantity" required>
                        <label class="form-label" for="now-cost">@lang('Unit cost') ({{ \App\Models\SystemSetting::currencySymbol() }})</label>
                        <input type="number" inputmode="decimal" min="0" step="0.0001" class="form-control mb-3" id="now-cost" name="unit_cost" required>
                        <label class="form-label" for="now-reference">@lang('Invoice number')</label>
                        <input type="text" class="form-control mb-3" id="now-reference" name="reference" maxlength="100">
                        <div class="form-label">@lang('Invoice photos')</div>
                        <x-photo-field name="photo" multiple />
                    </fieldset>
                    <fieldset class="border-0 p-0 m-0 d-none" data-purchase-request disabled>
                        <p class="small text-body-secondary">@lang('Request the approval before buying.')</p>
                        <label class="form-label" for="purchase-supplier">@lang('Supplier')</label>
                        <select class="form-select mb-3" id="purchase-supplier" name="supplier_id" required></select>
                        <label class="form-label" for="purchase-item">@lang('Item')</label>
                        <select class="form-select mb-3" id="purchase-item" name="item_id" required></select>
                        <label class="form-label" for="purchase-quantity">@lang('Quantity')</label>
                        <input type="number" inputmode="decimal" min="0.001" step="0.001" class="form-control mb-3" id="purchase-quantity" name="quantity" required>
                        <label class="form-label" for="purchase-estimate">@lang('Estimated cost') ({{ \App\Models\SystemSetting::currencySymbol() }})</label>
                        <input type="number" inputmode="decimal" min="0" step="0.01" class="form-control" id="purchase-estimate" name="estimated_cost">
                    </fieldset>
                    <fieldset class="border-0 p-0 m-0 d-none" data-purchase-receipt disabled>
                        <input type="hidden" name="purchase_id">
                        <label class="form-label" for="received-quantity">@lang('Received quantity')</label>
                        <input type="number" inputmode="decimal" min="0.001" step="0.001" class="form-control mb-3" id="received-quantity" name="received_quantity" required>
                        <label class="form-label" for="actual-cost">@lang('Actual unit cost') ({{ \App\Models\SystemSetting::currencySymbol() }})</label>
                        <input type="number" inputmode="decimal" min="0" step="0.01" class="form-control mb-3" id="actual-cost" name="actual_unit_cost" required>
                        <label class="form-label" for="purchase-reference">@lang('Invoice number')</label>
                        <input type="text" class="form-control mb-3" id="purchase-reference" name="reference" maxlength="100">
                        <div class="form-label">@lang('Invoice photos')</div>
                        <x-photo-field name="photo" multiple />
                    </fieldset>
                </div>
                <div class="modal-footer d-grid">
                    <button type="submit" class="btn btn-primary portal-icon-btn">@lang('Save')</button>
                </div>
            </form>
        </div>
    </div>

    <div class="modal fade" id="void-modal" tabindex="-1" aria-labelledby="void-title" aria-hidden="true">
        <div class="modal-dialog modal-dialog-centered">
            <form class="modal-content bg-surface" data-void-form>
                <div class="modal-header">
                    <h2 class="modal-title h6 fw-semibold" id="void-title">@lang('Request void')</h2>
                    <button type="button" class="btn-close portal-icon-btn" data-bs-dismiss="modal" aria-label="@lang('Close')"></button>
                </div>
                <div class="modal-body">
                    <input type="hidden" name="order_uuid">
                    <label class="form-label" for="void-reason">@lang('Reason')</label>
                    <textarea class="form-control" id="void-reason" name="reason" rows="3" maxlength="500" required></textarea>
                </div>
                <div class="modal-footer d-grid">
                    <button type="submit" class="btn btn-danger portal-icon-btn">@lang('Request void')</button>
                </div>
            </form>
        </div>
    </div>

    <div class="modal fade" id="pause-modal" tabindex="-1" aria-labelledby="pause-title" aria-hidden="true">
        <div class="modal-dialog modal-dialog-centered">
            <form class="modal-content bg-surface" data-pause-form>
                <div class="modal-header">
                    <h2 class="modal-title h6 fw-semibold" id="pause-title">@lang('Pause')</h2>
                    <button type="button" class="btn-close portal-icon-btn" data-bs-dismiss="modal" aria-label="@lang('Close')"></button>
                </div>
                <div class="modal-body">
                    <input type="hidden" name="order_uuid">
                    <input type="hidden" name="labor_id">
                    <div class="d-grid gap-2 mb-3">
                        @foreach (\App\Enums\PauseReasonEnum::cases() as $reason)
                            <button type="submit" class="btn btn-outline-warning portal-icon-btn text-body" value="{{ $reason->value }}">{{ $reason->label() }}</button>
                        @endforeach
                    </div>
                    <label class="form-label" for="reason">@lang('Other reason')</label>
                    <textarea class="form-control" id="reason" name="reason" rows="2" maxlength="500"></textarea>
                </div>
                <div class="modal-footer d-grid">
                    <button type="submit" class="btn btn-warning portal-icon-btn">@lang('Pause')</button>
                </div>
            </form>
        </div>
    </div>

    <div class="modal fade" id="doer-modal" tabindex="-1" aria-labelledby="doer-title" aria-hidden="true">
        <div class="modal-dialog modal-dialog-centered modal-dialog-scrollable">
            <form class="modal-content bg-surface" data-doer-form>
                <div class="modal-header">
                    <h2 class="modal-title h6 fw-semibold" id="doer-title">@lang('Who did it?')</h2>
                    <button type="button" class="btn-close portal-icon-btn" data-bs-dismiss="modal" aria-label="@lang('Close')"></button>
                </div>
                <div class="modal-body">
                    <input type="hidden" name="order_uuid">
                    <input type="hidden" name="labor_id">
                    <input type="hidden" name="action">
                    <input type="hidden" name="mechanic_id">
                    <input type="search" class="form-control mb-3" data-doer-search placeholder="@lang('Search')" aria-label="@lang('Search')" autocomplete="off">
                    <div class="list-group mb-3" data-doer-list></div>
                    <p class="text-body-secondary small mb-3 d-none" data-doer-empty>@lang('No results.')</p>
                    <div class="d-flex align-items-center justify-content-between d-none" data-doer-pager>
                        <button type="button" class="btn btn-outline-primary portal-icon-btn" data-doer-prev aria-label="@lang('Previous')"><i class="fa-solid fa-chevron-left"></i></button>
                        <span class="small" data-doer-page></span>
                        <button type="button" class="btn btn-outline-primary portal-icon-btn" data-doer-next aria-label="@lang('Next')"><i class="fa-solid fa-chevron-right"></i></button>
                    </div>
                </div>
                <div class="modal-footer d-grid">
                    <button type="submit" class="btn btn-primary portal-icon-btn">@lang('Save')</button>
                </div>
            </form>
        </div>
    </div>

    <div class="modal fade" id="task-modal" tabindex="-1" aria-labelledby="task-title" aria-hidden="true">
        <div class="modal-dialog modal-dialog-centered modal-dialog-scrollable">
            <form class="modal-content bg-surface" data-task-form>
                <div class="modal-header">
                    <h2 class="modal-title h6 fw-semibold" id="task-title">@lang('Add job')</h2>
                    <button type="button" class="btn-close portal-icon-btn" data-bs-dismiss="modal" aria-label="@lang('Close')"></button>
                </div>
                <div class="modal-body">
                    <input type="hidden" name="order_uuid">
                    <label class="form-label" for="task-job">@lang('Job')</label>
                    <select class="form-select mb-3" id="task-job" name="job_type_id" required></select>
                    <label class="form-label" for="task-note">@lang('Notes')</label>
                    <textarea class="form-control" id="task-note" name="note" rows="2" maxlength="500"></textarea>
                </div>
                <div class="modal-footer d-grid">
                    <button type="submit" class="btn btn-primary portal-icon-btn">@lang('Save')</button>
                </div>
            </form>
        </div>
    </div>

    <div class="modal fade" id="finish-modal" tabindex="-1" aria-labelledby="finish-title" aria-hidden="true">
        <div class="modal-dialog modal-dialog-centered modal-sm">
            <form class="modal-content bg-surface" data-finish-form>
                <div class="modal-body text-center p-4">
                    <input type="hidden" name="order_uuid">
                    <h2 class="h6 fw-semibold mb-3" id="finish-title">@lang('Finish this repair?')</h2>
                    <div class="d-grid gap-2">
                        <button type="submit" class="btn btn-primary portal-icon-btn">@lang('Finish')</button>
                        <button type="button" class="btn btn-link portal-icon-btn" data-bs-dismiss="modal">@lang('Back')</button>
                    </div>
                </div>
            </form>
        </div>
    </div>

    <div class="modal fade" id="material-modal" tabindex="-1" aria-labelledby="material-title" aria-hidden="true">
        <div class="modal-dialog modal-fullscreen-sm-down modal-dialog-scrollable">
            <form class="modal-content bg-surface" data-material-form data-order-form>
                <div class="modal-header">
                    <h2 class="modal-title h6 fw-semibold" id="material-title">@lang('Material')</h2>
                    <button type="button" class="btn-close portal-icon-btn" data-bs-dismiss="modal" aria-label="@lang('Close')"></button>
                </div>
                <div class="modal-body">
                    <input type="hidden" name="order_uuid">
                    <div class="btn-group w-100 mb-3" role="group" aria-label="@lang('Material')">
                        <button type="button" class="btn btn-primary portal-icon-btn" data-material-mode="stock"><i class="fa-solid fa-boxes-stacked me-1"></i>@lang('From inventory')</button>
                        <button type="button" class="btn btn-outline-primary portal-icon-btn" data-material-mode="external"><i class="fa-solid fa-receipt me-1"></i>@lang('Outside inventory')</button>
                        <button type="button" class="btn btn-outline-primary portal-icon-btn" data-material-mode="customer"><i class="fa-solid fa-hand-holding me-1"></i>@lang('From the customer')</button>
                    </div>
                    <div class="alert alert-info py-2 small d-none" data-suggested-parts></div>
                    <fieldset data-stock-fields class="border-0 p-0 m-0">
                        <label class="form-label" for="material-item">@lang('Item')</label>
                        <select class="form-select mb-3" id="material-item" name="item_id" required></select>
                        <label class="form-label" for="quantity">@lang('Quantity')</label>
                        <input type="number" inputmode="decimal" min="0.001" step="0.001" class="form-control mb-3" id="quantity" name="quantity" required>
                        <label class="form-label" for="position">@lang('Position')</label>
                        <select class="form-select mb-3" id="position" name="position">
                            <option value="">—</option>
                            @foreach (\App\Enums\PartPositionEnum::cases() as $position)
                                <option value="{{ $position->value }}">{{ $position->label() }}</option>
                            @endforeach
                        </select>
                    </fieldset>
                    <fieldset data-external-fields class="border-0 p-0 m-0 d-none" disabled>
                        <label class="form-label" for="description">@lang('Description')</label>
                        <textarea class="form-control mb-3" id="description" name="description" rows="2" maxlength="500" required></textarea>
                        <label class="form-label" for="amount">@lang('Cost') ({{ \App\Models\SystemSetting::currencySymbol() }})</label>
                        <input type="number" inputmode="decimal" min="0.01" step="0.01" class="form-control mb-3" id="amount" name="amount" required>
                        <label class="form-label" for="invoice">@lang('Invoice number')</label>
                        <input type="text" class="form-control mb-3" id="invoice" name="invoice_number" maxlength="60">
                        <div class="form-label">@lang('Invoice photo')</div>
                        <x-photo-field name="photo" class="mb-3" />
                    </fieldset>
                    <fieldset data-customer-fields class="border-0 p-0 m-0 d-none" disabled>
                        <div class="alert alert-info py-2 small">@lang('Brought by the customer: it is not taken from the inventory and is not billed.')</div>
                        <label class="form-label" for="part-description">@lang('Description')</label>
                        <input type="text" class="form-control mb-3" id="part-description" name="part_description" maxlength="150" required>
                        <div class="row g-2 mb-3">
                            <div class="col-6">
                                <label class="form-label" for="part-quantity">@lang('Quantity')</label>
                                <input type="number" inputmode="decimal" min="0.001" step="0.001" class="form-control" id="part-quantity" name="part_quantity" required>
                            </div>
                            <div class="col-6">
                                <label class="form-label" for="part-unit">@lang('Unit')</label>
                                <input type="text" class="form-control" id="part-unit" name="part_unit" maxlength="20">
                            </div>
                        </div>
                    </fieldset>
                    <button type="submit" class="btn btn-primary portal-icon-btn w-100 mb-4"><i class="fa-solid fa-plus me-1"></i>@lang('Add')</button>
                    <div class="d-none" data-material-lines>
                        <div class="form-label">@lang('Materials taken')</div>
                        <div class="list-group" data-material-lines-list></div>
                        <fieldset class="border rounded-3 p-3 mt-3 d-none" data-return-panel disabled>
                            <div class="fw-semibold small mb-2"><i class="fa-solid fa-rotate-left me-1"></i>@lang('Return material'): <span data-return-label></span></div>
                            <label class="form-label" for="return-quantity">@lang('Quantity')</label>
                            <input type="number" inputmode="decimal" min="0.001" step="0.001" class="form-control mb-3" id="return-quantity" required>
                            <label class="form-label" for="return-condition">@lang('Condition')</label>
                            <select class="form-select mb-3" id="return-condition" required>
                                @foreach (\App\Enums\ReturnConditionEnum::cases() as $condition)
                                    <option value="{{ $condition->value }}">{{ $condition->label() }}</option>
                                @endforeach
                            </select>
                            <label class="form-label" for="return-reason">@lang('Reason')</label>
                            <textarea class="form-control mb-3" id="return-reason" rows="2" maxlength="500" required></textarea>
                            <div class="row g-2">
                                <div class="col-6"><button type="button" class="btn btn-outline-secondary portal-icon-btn w-100" data-return-cancel>@lang('Cancel')</button></div>
                                <div class="col-6"><button type="button" class="btn btn-primary portal-icon-btn w-100" data-return-save>@lang('Return')</button></div>
                            </div>
                        </fieldset>
                    </div>
                </div>
            </form>
        </div>
    </div>

    <div class="modal fade" id="checklist-modal" tabindex="-1" aria-labelledby="checklist-title" aria-hidden="true" data-bs-backdrop="static">
        <div class="modal-dialog modal-fullscreen-sm-down modal-dialog-scrollable">
            <form class="modal-content bg-surface" data-checklist-form>
                <div class="modal-header">
                    <h2 class="modal-title h6 fw-semibold" id="checklist-title">@lang('Checklist')</h2>
                    <button type="button" class="btn-close portal-icon-btn" data-bs-dismiss="modal" aria-label="@lang('Close')"></button>
                </div>
                <div class="modal-body">
                    <div class="alert alert-danger d-none" data-form-error></div>
                    <input type="hidden" name="order_uuid">
                    <input type="hidden" name="template_id">
                    <button type="button" class="btn btn-outline-success portal-icon-btn w-100 mb-3" data-all-ok><i class="fa-solid fa-check-double me-1"></i>@lang('Mark everything OK')</button>
                    <div data-points></div>
                </div>
                <div class="modal-footer d-grid">
                    <button type="submit" class="btn btn-primary portal-icon-btn">@lang('Save')</button>
                </div>
            </form>
        </div>
    </div>

    <div class="modal fade" id="photo-modal" tabindex="-1" aria-labelledby="photo-title" aria-hidden="true" data-bs-backdrop="static">
        <div class="modal-dialog modal-fullscreen-sm-down modal-dialog-scrollable">
            <form class="modal-content bg-surface" data-photo-form>
                <div class="modal-header">
                    <h2 class="modal-title h6 fw-semibold" id="photo-title">@lang('Photo')</h2>
                    <button type="button" class="btn-close portal-icon-btn" data-bs-dismiss="modal" aria-label="@lang('Close')"></button>
                </div>
                <div class="modal-body">
                    <div class="alert alert-danger d-none" data-form-error></div>
                    <input type="hidden" name="order_uuid">
                    <label class="form-label" for="photo-type">@lang('Type')</label>
                    <select class="form-select mb-3" id="photo-type" name="type" required>
                        @foreach (\App\Enums\EvidenceTypeEnum::cases() as $type)
                            <option value="{{ $type->value }}">{{ $type->label() }}</option>
                        @endforeach
                    </select>
                    <div class="form-label">@lang('Photos')</div>
                    <x-photo-field name="photo" multiple required />
                    <div class="form-label mt-3 d-none" data-saved-title>@lang('Saved photos')</div>
                    <div class="row g-2" data-saved-photos></div>
                    <div class="form-label mt-3 d-none" data-pending-title>@lang('Waiting to be sent')</div>
                    <div class="row g-2" data-pending-photos></div>
                </div>
                <div class="modal-footer d-grid">
                    <button type="submit" class="btn btn-primary portal-icon-btn">@lang('Save')</button>
                </div>
            </form>
        </div>
    </div>

    <div class="modal fade" id="signature-modal" tabindex="-1" aria-labelledby="signature-title" aria-hidden="true" data-bs-backdrop="static">
        <div class="modal-dialog modal-fullscreen-sm-down modal-dialog-scrollable">
            <form class="modal-content bg-surface" data-signature-form>
                <div class="modal-header">
                    <h2 class="modal-title h6 fw-semibold" id="signature-title">@lang('Signature')</h2>
                    <button type="button" class="btn-close portal-icon-btn" data-bs-dismiss="modal" aria-label="@lang('Close')"></button>
                </div>
                <div class="modal-body">
                    <div class="alert alert-danger d-none" data-form-error></div>
                    <input type="hidden" name="order_uuid">
                    <label class="form-label" for="signer-name">@lang('Signer name')</label>
                    <input type="text" class="form-control mb-3" id="signer-name" name="signer_name" maxlength="150" required>
                    <div class="d-flex justify-content-between align-items-center">
                        <span class="form-label mb-0">@lang('Signature')</span>
                        <button type="button" class="btn btn-link portal-icon-btn" data-signature-clear>@lang('Clear')</button>
                    </div>
                    <canvas class="portal-signature w-100 border rounded-3" width="600" height="240" aria-label="@lang('Signature')"></canvas>
                </div>
                <div class="modal-footer d-grid">
                    <button type="submit" class="btn btn-primary portal-icon-btn">@lang('Save')</button>
                </div>
            </form>
        </div>
    </div>

    <div class="modal fade" id="outside-modal" tabindex="-1" aria-labelledby="outside-title" aria-hidden="true" data-bs-backdrop="static">
        <div class="modal-dialog modal-fullscreen-sm-down modal-dialog-scrollable">
            <form class="modal-content bg-surface" data-outside-form>
                <div class="modal-header">
                    <h2 class="modal-title h6 fw-semibold" id="outside-title">@lang('Location')</h2>
                    <button type="button" class="btn-close portal-icon-btn" data-bs-dismiss="modal" aria-label="@lang('Close')"></button>
                </div>
                <div class="modal-body">
                    <div class="alert alert-danger d-none" data-form-error></div>
                    <input type="hidden" name="order_uuid">
                    <div class="alert alert-warning"><i class="fa-solid fa-location-dot me-2"></i><strong>@lang('Outside the workshop area')</strong><div data-distance></div></div>
                    <label class="form-label" for="comment">@lang('Comment (optional)')</label>
                    <textarea class="form-control" id="comment" name="comment" rows="3" maxlength="500"></textarea>
                </div>
                <div class="modal-footer d-grid">
                    <button type="submit" class="btn btn-primary portal-icon-btn">@lang('Continue')</button>
                </div>
            </form>
        </div>
    </div>
@endsection

@push('scripts')
    @vite('resources/js/field.js')
@endpush
