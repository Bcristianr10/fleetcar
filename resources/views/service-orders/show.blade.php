@extends('layouts.home')

@section('contenido')
    @php($local = fn ($date) => $date?->timezone('America/Bogota')->format('d/m/Y H:i') ?? '—')
    <div class="container-fluid px-3 px-lg-4 py-4">
        @include('partials.page-header', ['title' => __('Order #:id', ['id' => $order->id]), 'backUrl' => route('service-orders.index'), 'actionUrl' => route('vehicles.history', $order->serviceRequest->vehicle), 'actionLabel' => __('Vehicle history'), 'actionIcon' => 'fa-truck', 'actionOutline' => true, 'subtitle' => $order->serviceRequest->vehicle->plate.' · '.$order->workshop->name.($order->site === \App\Enums\ServiceSiteEnum::Road ? ' · '.$order->site->label() : '')])

        @if ($order->serviceRequest->is_retroactive)
            <div class="alert alert-secondary d-flex align-items-center gap-2">
                <i class="fa-solid fa-clock-rotate-left"></i>
                <span>@lang('Historical record entered by :user.', ['user' => $order->serviceRequest->recordedBy?->name ?? '—'])</span>
            </div>
        @endif

        @if ($order->finished_at)
            <a class="btn btn-outline-primary portal-icon-btn mb-3 d-inline-flex align-items-center gap-2" href="{{ route('service-orders.print', $order) }}" target="_blank" rel="noopener"><i class="fa-solid fa-file-pdf"></i>@lang('Customer report')</a>
        @endif

        <div class="card bg-surface border rounded-4 mb-3">
            <dl class="card-body row g-3 mb-0">
                @foreach ([__('Status') => $order->status->label(), __('Mechanics') => $order->serviceRequest->mechanic->name, __('Start') => $local($order->started_at),
                    __('Finish') => $local($order->finished_at), __('Minutes (net / estimated)') => ($order->net_minutes ?? '—').' / '.($order->estimated_minutes ?? '—'), __('Cost') => \App\Models\SystemSetting::money($order->total_cost)] + ($order->delivered_to ? [__('Delivered to') => $order->delivered_to] : []) as $label => $value)
                    <div class="col-6 col-md-4">
                        <dt class="small text-body-secondary fw-normal">{{ $label }}</dt>
                        <dd class="fw-medium mb-0">{{ $value }}</dd>
                    </div>
                @endforeach
            </dl>
        </div>

        @can(\App\Enums\PermissionsEnum::ApproveServiceOrders->value)
            @foreach ($order->takeoverRequests->where('status', \App\Enums\ApprovalStatusEnum::Pending) as $takeover)
                <form method="post" action="{{ route('service-orders.takeover', $takeover) }}" class="card bg-surface border border-warning rounded-4 mb-3">
                    @csrf
                    <div class="card-body">
                        <h2 class="h6 fw-semibold"><i class="fa-solid fa-user-plus me-1"></i>@lang(':user asks to join this order.', ['user' => $takeover->user->name])</h2>
                        @if ($takeover->note)
                            <p class="small text-body-secondary">{{ $takeover->note }}</p>
                        @endif
                        <label class="form-label" for="takeover-note-{{ $takeover->id }}">@lang('Notes')</label>
                        <input type="text" class="form-control mb-3" id="takeover-note-{{ $takeover->id }}" name="resolution_note" maxlength="500">
                        <div class="d-grid d-sm-flex gap-2">
                            <button type="submit" name="decision" value="approve" class="btn btn-success portal-icon-btn"><i class="fa-solid fa-check me-1"></i>@lang('Approve')</button>
                            <button type="submit" name="decision" value="reject" class="btn btn-outline-danger portal-icon-btn"><i class="fa-solid fa-xmark me-1"></i>@lang('Reject')</button>
                        </div>
                    </div>
                </form>
            @endforeach
        @endcan

        @if ($mechanics !== null)
            <div class="card bg-surface border rounded-4 mb-3">
                <div class="card-body row g-3">
                    <form class="col-12 col-lg-6" method="post" action="{{ route('service-orders.reassign', $order) }}">
                        @csrf
                        <label class="form-label" for="mechanic_id">@lang('Reassign to')</label>
                        <div class="input-group">
                            <select class="form-select" id="mechanic_id" name="mechanic_id" required>
                                @foreach ($mechanics as $id => $name)
                                    <option value="{{ $id }}" @selected($id === $order->serviceRequest->mechanic_id)>{{ $name }}</option>
                                @endforeach
                            </select>
                            <button type="submit" class="btn btn-outline-primary portal-icon-btn">@lang('Save')</button>
                        </div>
                    </form>
                    <form class="col-12" method="post" action="{{ route('service-orders.mechanics', $order) }}">
                        @csrf
                        <span class="form-label d-block">@lang('Assigned mechanics')</span>
                        <div class="row g-2 mb-2">
                            @foreach ($mechanics as $id => $name)
                                <div class="col-12 col-sm-6 col-lg-4">
                                    <div class="form-check">
                                        <input class="form-check-input" type="checkbox" id="mechanic-{{ $id }}" name="mechanic_ids[]" value="{{ $id }}" @checked($order->assignedMechanics->contains('id', $id)) @disabled($id === $order->serviceRequest->mechanic_id)>
                                        <label class="form-check-label" for="mechanic-{{ $id }}">{{ $name }}</label>
                                    </div>
                                </div>
                            @endforeach
                        </div>
                        <button type="submit" class="btn btn-outline-primary portal-icon-btn">@lang('Save')</button>
                    </form>
                </div>
            </div>
        @endif

        @if ($order->serviceRequest->warrantyApproval)
            @php($approval = $order->serviceRequest->warrantyApproval)
            <div class="alert alert-info">
                <strong><i class="fa-solid fa-shield-halved me-1"></i>@lang('Done in-house under warranty')</strong>
                <div>{{ $approval->reason }}</div>
                <div class="small">@lang('Approved by') {{ $approval->resolvedBy?->name }} · {{ $approval->resolved_at ? $local($approval->resolved_at) : '' }}</div>
            </div>
        @endif

        @if (auth()->user()->seesAllServiceOrders() && $order->real_cost !== null)
            <div class="card bg-surface border rounded-4 mb-3">
                <dl class="card-body row g-3 mb-0">
                    @foreach ([
                        __('Internal labor') => \App\Models\SystemSetting::money($order->internal_labor_cost).' · '.\App\Models\SystemSetting::money($order->hourly_cost_applied).'/h',
                        __('Outsourced expenses') => \App\Models\SystemSetting::money($order->externalExpenses->where('status', \App\Enums\ExpenseStatusEnum::Approved)->sum('amount')),
                        __('Real cost') => \App\Models\SystemSetting::money($order->real_cost),
                    ] + ($order->serviceRequest->vehicle->ownership === \App\Enums\OwnershipEnum::External ? [
                        __('Parts margin') => \App\Models\SystemSetting::money($order->partsMargin()),
                        __('To bill') => \App\Models\SystemSetting::money((float) $order->real_cost + $order->partsMargin() + (float) $order->rescue_amount),
                    ] : []) as $label => $value)
                        <div class="col-12 col-md-4">
                            <dt class="small text-body-secondary fw-normal">{{ $label }}</dt>
                            <dd class="fw-medium mb-0">{{ $value }}</dd>
                        </div>
                    @endforeach
                </dl>
            </div>
        @endif

        @if ($order->billsRescue() && auth()->user()->can(\App\Enums\PermissionsEnum::ManageServiceOrders->value))
            <form class="card bg-surface border rounded-4 mb-3" method="post" action="{{ route('service-orders.rescue-amount', $order) }}">
                @csrf
                @method('put')
                <div class="card-body">
                    <label class="form-label" for="rescue_amount">@lang('Rescue service amount') ({{ \App\Models\SystemSetting::currencySymbol() }})</label>
                    <div class="input-group">
                        <input type="number" inputmode="decimal" step="0.01" min="0" class="form-control @error('rescue_amount') is-invalid @enderror" id="rescue_amount" name="rescue_amount" value="{{ old('rescue_amount', $order->rescue_amount) }}">
                        <button type="submit" class="btn btn-outline-primary portal-icon-btn"><i class="fa-solid fa-floppy-disk me-1"></i>@lang('Save')</button>
                    </div>
                    <div class="form-text">@lang('It adds to what is billed to the owner in the finance report.')</div>
                </div>
            </form>
        @endif

        @if ($order->status === \App\Enums\ServiceOrderStatusEnum::PendingApproval)
            @can(\App\Enums\PermissionsEnum::ApproveServiceOrders->value)
                <form class="card bg-surface border border-warning rounded-4 mb-3" method="post" action="{{ route('service-orders.approve', $order) }}">
                    @csrf
                    <div class="card-body">
                        <h2 class="h6 fw-semibold"><i class="fa-solid fa-clipboard-check me-1"></i>@lang('Pending approval')</h2>
                        <label class="form-label" for="review-notes">@lang('Notes')</label>
                        <textarea class="form-control mb-3" id="review-notes" name="notes" rows="2" maxlength="500"></textarea>
                        <div class="d-grid d-sm-flex gap-2">
                            <button type="submit" class="btn btn-success portal-icon-btn"><i class="fa-solid fa-check me-1"></i>@lang('Approve and close')</button>
                            <button type="submit" class="btn btn-outline-danger portal-icon-btn" formaction="{{ route('service-orders.return', $order) }}"><i class="fa-solid fa-rotate-left me-1"></i>@lang('Return for rework')</button>
                        </div>
                        <div class="form-text">@lang('A note is required to return the order.')</div>
                    </div>
                </form>
            @else
                <div class="alert alert-warning">@lang('Waiting for the supervisor to approve this order.')</div>
            @endcan
        @endif

        @foreach ($order->reviews as $review)
            <div class="alert alert-{{ $review->decision === \App\Enums\ReviewDecisionEnum::Approved ? 'success' : 'warning' }}">
                <strong>{{ $review->decision->label() }}</strong> · {{ $review->user->name }} · {{ $local($review->created_at) }}
                @if ($review->notes)
                    <div>{{ $review->notes }}</div>
                @endif
            </div>
        @endforeach

        @if ($mechanics !== null)
            <div class="card bg-surface border rounded-4 mb-3">
                <div class="card-body row g-3">
&
                        @csrf
                        <label class="form-label" for="void-reason">@lang('Void order')</label>
                        <div class="input-group">
                            <input type="text" class="form-control" id="void-reason" name="reason" maxlength="500" placeholder="@lang('Reason')" required>
                            <button type="submit" class="btn btn-outline-danger portal-icon-btn">@lang('Request void')</button>
                        </div>
                    </form>
                </div>
            </div>
        @endif

        @foreach ($order->voids as $void)
            <div class="alert alert-warning">
                <strong>@lang('Void requests'): {{ $void->status->label() }}</strong>
                <div>{{ $void->reason }}</div>
                @if ($void->rejection_reason)
                    <div>@lang('Rejection reason'): {{ $void->rejection_reason }}</div>
                @endif
                <div class="small">{{ $void->requestedBy->name }} · {{ $local($void->requested_at) }} @if ($void->authorizedBy) → {{ $void->authorizedBy->name }} · {{ $local($void->resolved_at) }} @endif</div>
            </div>
        @endforeach

        @if ($order->labors->isNotEmpty())
            <h2 class="h6 fw-semibold">@lang('Labor')</h2>
            <ul class="list-group mb-3">
                @foreach ($order->labors as $labor)
                    <li class="list-group-item bg-surface d-flex flex-wrap justify-content-between gap-2">
                        <span>
                            {{ $labor->jobType->jobCategory?->name }} · {{ $labor->jobType->name }}
                            <span class="badge rounded-pill bg-secondary-subtle text-secondary-emphasis">{{ $labor->status->label() }}</span>
                            @if ($labor->added_during_progress)
                                <span class="badge rounded-pill bg-info-subtle text-info-emphasis">@lang('Added during the work')</span>
                            @endif
                            <span class="small text-body-secondary">{{ $labor->note }}</span>
                            @foreach ($labor->sessions->groupBy('user_id') as $sessions)
                                <span class="d-block small text-body-secondary">{{ $sessions->first()->user->name }} · {{ $sessions->sum(fn ($session): int => $session->minutes()) }} min</span>
                            @endforeach
                        </span>
                        <span class="text-nowrap">{{ $labor->applied_rate }}</span>
                        @can(\App\Enums\PermissionsEnum::EditServiceOrderItems->value)
                            @if ($order->status !== \App\Enums\ServiceOrderStatusEnum::Voided)
                                <div class="w-100">
                                    <form class="input-group input-group-sm" method="post" action="{{ route('service-orders.labors.update', $labor) }}">
                                        @csrf
                                        @method('PUT')
                                        <input type="number" inputmode="decimal" step="0.01" min="0" class="form-control" name="applied_rate" value="{{ $labor->applied_rate }}" aria-label="@lang('Flat rate')" required>
                                        <input type="text" class="form-control" name="note" maxlength="500" value="{{ $labor->note }}" aria-label="@lang('Notes')">
                                        <button type="submit" class="btn btn-outline-primary portal-icon-btn" aria-label="@lang('Save')" title="@lang('Save')"><i class="fa-solid fa-floppy-disk"></i></button>
                                        <button type="submit" class="btn btn-outline-danger portal-icon-btn" form="delete-labor-{{ $labor->id }}" aria-label="@lang('Delete')" title="@lang('Delete')"><i class="fa-solid fa-trash"></i></button>
                                    </form>
                                    <form id="delete-labor-{{ $labor->id }}" method="post" action="{{ route('service-orders.labors.destroy', $labor) }}">@csrf @method('DELETE')</form>
                                </div>
                            @endif
                        @endcan
                    </li>
                @endforeach
            </ul>
        @endif

        @if ($order->notes)
            <div class="card bg-surface border rounded-4 mb-3">
                <div class="card-body">
                    <h2 class="h6 fw-semibold">@lang('Notes')</h2>
                    <p class="mb-0 text-break" style="white-space: pre-line">{{ $order->notes }}</p>
                </div>
            </div>
        @endif

        @if ($order->historicalPartUsages->isNotEmpty())
            <div class="card bg-surface border rounded-4 mb-3">
                <div class="card-body">
                    <h2 class="h6 fw-semibold">@lang('Parts from the historical record')</h2>
                    <ul class="list-group list-group-flush">
                        @foreach ($order->historicalPartUsages as $usage)
                            <li class="list-group-item bg-transparent px-0 d-flex justify-content-between gap-2">
                                <span>{{ $usage->item->name }}</span>
                                <span class="text-nowrap">{{ (float) $usage->quantity }} {{ $usage->item->unit }}</span>
                            </li>
                        @endforeach
                    </ul>
                </div>
            </div>
        @endif

        @if ($order->materialIssues->isNotEmpty())
            <h2 class="h6 fw-semibold">@lang('Materials')</h2>
            <ul class="list-group mb-3">
                @foreach ($order->materialIssues->flatMap->materialIssueLines as $line)
                    <li class="list-group-item bg-surface d-flex justify-content-between gap-2">
                        <span>
                            {{ $line->batch->purchaseOrderLine->item->name }}
                            <span class="d-block small text-body-secondary">{{ $line->position ? __($line->position) : '' }}</span>
                        </span>
                        <span class="text-end text-nowrap">{{ (float) $line->quantity }} {{ $line->batch->purchaseOrderLine->item->unit }}<span class="d-block small text-body-secondary">× {{ \App\Models\SystemSetting::money($line->unit_cost) }}</span></span>
                    </li>
                    @if ($pending = $outstanding->get($line->id))
                        <li class="list-group-item bg-surface">
                            <button class="btn btn-outline-primary portal-icon-btn w-100 w-md-auto" type="button" data-bs-toggle="collapse" data-bs-target="#return-{{ $line->id }}"><i class="fa-solid fa-rotate-left me-1"></i>@lang('Return to stock')</button>
                            <form class="collapse mt-3" id="return-{{ $line->id }}" method="post" action="{{ route('service-orders.return-material', $order) }}">
                                @csrf
                                <input type="hidden" name="line_id" value="{{ $line->id }}">
                                <div class="row g-3">
                                    <div class="col-12 col-md-4">
                                        <label class="form-label" for="return-qty-{{ $line->id }}">@lang('Quantity') (@lang('up to') {{ (float) $pending->outstanding }})</label>
                                        <input type="number" inputmode="decimal" class="form-control" id="return-qty-{{ $line->id }}" name="quantity" min="0.001" max="{{ (float) $pending->outstanding }}" step="0.001" value="{{ (float) $pending->outstanding }}" required>
                                    </div>
                                    <div class="col-12 col-md-4">
                                        <label class="form-label" for="return-cond-{{ $line->id }}">@lang('Condition')</label>
                                        <select class="form-select" id="return-cond-{{ $line->id }}" name="condition" required>
                                            @foreach (\App\Enums\ReturnConditionEnum::cases() as $condition)
                                                <option value="{{ $condition->value }}">{{ $condition->label() }}</option>
                                            @endforeach
                                        </select>
                                    </div>
                                    <div class="col-12 col-md-4">
                                        <label class="form-label" for="return-reason-{{ $line->id }}">@lang('Reason')</label>
                                        <input type="text" class="form-control" id="return-reason-{{ $line->id }}" name="reason" maxlength="500" required>
                                    </div>
                                    <div class="col-12"><button type="submit" class="btn btn-primary portal-icon-btn w-100 w-md-auto">@lang('Return to stock')</button></div>
                                </div>
                            </form>
                        </li>
                    @endif
                @endforeach
            </ul>
        @endif

        @if ($order->customerParts->isNotEmpty())
            <h2 class="h6 fw-semibold">@lang('Customer-supplied parts')</h2>
            <ul class="list-group mb-3">
                @foreach ($order->customerParts as $part)
                    <li class="list-group-item bg-surface d-flex justify-content-between gap-2">
                        <span>{{ $part->description }} <span class="d-block small text-body-secondary">{{ $part->registeredBy->name }} · {{ $local($part->registered_at) }}</span></span>
                        <span class="text-end text-nowrap">{{ (float) $part->quantity }} {{ $part->unit }}<span class="d-block small text-body-secondary">@lang('Not billed')</span></span>
                    </li>
                @endforeach
            </ul>
        @endif

        @if ($order->materialReturns->isNotEmpty())
            <h2 class="h6 fw-semibold">@lang('Returned material')</h2>
            <ul class="list-group mb-3">
                @foreach ($order->materialReturns as $return)
                    <li class="list-group-item bg-surface">
                        @foreach ($return->materialReturnLines as $returnLine)
                            <div>{{ $returnLine->materialIssueLine->batch->purchaseOrderLine->item->name }} · {{ (float) $returnLine->quantity }} · {{ $returnLine->status->label() }}</div>
                        @endforeach
                        <div class="small text-body-secondary">{{ $local($return->date) }} · {{ $return->user->name }} · {{ $return->reason }}</div>
                    </li>
                @endforeach
            </ul>
        @endif

        @if ($order->pauses->isNotEmpty())
            <h2 class="h6 fw-semibold">@lang('Pauses')</h2>
            <ul class="list-group mb-3">
                @foreach ($order->pauses as $pause)
                    <li class="list-group-item bg-surface">
                        {{ __($pause->reason) }}
                        <div class="small text-body-secondary">{{ $local($pause->started_at) }} → {{ $local($pause->finished_at) }} @if ($pause->finished_at) ({{ (int) round($pause->started_at->diffInMinutes($pause->finished_at)) }} min) @endif</div>
                    </li>
                @endforeach
            </ul>
        @endif

        @if ($order->externalExpenses->isNotEmpty())
            <h2 class="h6 fw-semibold">@lang('External expenses')</h2>
            <ul class="list-group mb-3">
                @foreach ($order->externalExpenses as $expense)
                    <li class="list-group-item bg-surface d-flex justify-content-between gap-2">
                        <span>
                            {{ $expense->description }} {{ $expense->invoice_number }}
                            @if ($expense->file_url)
                                <a class="portal-icon-btn d-inline-flex align-items-center gap-1" href="{{ route('service-orders.invoice', $expense) }}" target="_blank"><i class="fa-solid fa-image"></i>@lang('Invoice')</a>
                            @endif
                            <span class="d-block small text-body-secondary">{{ $expense->registeredBy->name }} · {{ $local($expense->registered_at) }} @if ($expense->resolvedBy) → {{ $expense->resolvedBy->name }} @endif</span>
                        </span>
                        <span class="text-end text-nowrap">{{ \App\Models\SystemSetting::money($expense->amount) }}<span class="d-block small text-body-secondary">{{ $expense->status->label() }}</span><span class="d-block small text-wrap">{{ $expense->rejection_reason }}</span></span>
                    </li>
                @endforeach
            </ul>
        @endif

        @foreach ($order->serviceOrderChecklists as $checklist)
            <h2 class="h6 fw-semibold">@lang('Checklist') · {{ $checklist->stage->label() }}</h2>
            <ul class="list-group mb-3">
                @foreach ($checklist->answers as $answer)
                    <li class="list-group-item bg-surface d-flex justify-content-between gap-2">
                        <span>{{ __($answer->item->description) }} <span class="small text-body-secondary">{{ $answer->note }}</span></span>
                        <span @class(['badge align-self-start', 'bg-danger-subtle text-danger-emphasis' => $answer->result === \App\Enums\ChecklistResultEnum::Failure, 'bg-body-secondary text-body-secondary' => $answer->result !== \App\Enums\ChecklistResultEnum::Failure])>{{ $answer->result->label() }}</span>
                    </li>
                @endforeach
            </ul>
        @endforeach

        @if ($order->evidences->isNotEmpty())
            <h2 class="h6 fw-semibold">@lang('Photos')</h2>
            <div class="row g-2 mb-3">
                @foreach ($order->evidences as $evidence)
                    <figure class="col-6 col-md-3 mb-0">
                        <a href="{{ route('service-orders.evidence', $evidence) }}" target="_blank">
                            <img class="img-fluid rounded-3 border" src="{{ route('service-orders.evidence', $evidence) }}" alt="{{ $evidence->type->label() }}" loading="lazy">
                        </a>
                        <figcaption class="small text-body-secondary">
                            {{ $evidence->type->label() }} · {{ $local($evidence->device_date) }}
                            @if ($evidence->latitude !== null)
                                <a class="d-flex align-items-center gap-1 portal-icon-btn text-break" href="https://www.openstreetmap.org/?mlat={{ $evidence->latitude }}&mlon={{ $evidence->longitude }}&zoom=17" target="_blank" rel="noopener noreferrer">
                                    <i class="fa-solid fa-location-dot text-secondary"></i>{{ $evidence->latitude }}, {{ $evidence->longitude }}
                                </a>
                            @endif
                        </figcaption>
                    </figure>
                @endforeach
            </div>
        @endif

        @if ($order->signatures->isNotEmpty())
            <h2 class="h6 fw-semibold">@lang('Signatures')</h2>
            <div class="row g-2 mb-3">
                @foreach ($order->signatures as $signature)
                    <figure class="col-12 col-md-6 mb-0">
                        <img class="img-fluid bg-white rounded-3 border" src="{{ route('service-orders.signature', $signature) }}" alt="@lang('Signature')">
                        <figcaption class="small text-body-secondary">{{ $signature->stage->label() }} · {{ $signature->signer_name }}</figcaption>
                    </figure>
                @endforeach
            </div>
        @endif

        @php($located = $order->evidences->whereNotNull('latitude'))
        @if ($order->locationEvents->isNotEmpty() || $located->isNotEmpty())
            <h2 class="h6 fw-semibold">@lang('Location')</h2>
            @php($points = $order->locationEvents->whereNotNull('latitude')->values())
            @if ($points->isNotEmpty() || $located->isNotEmpty())
                <div class="portal-map rounded-3 border mb-2" data-order-map="{{ json_encode([
                    'workshop' => $order->workshop->latitude !== null ? ['latitude' => (float) $order->workshop->latitude, 'longitude' => (float) $order->workshop->longitude, 'radius' => $order->workshop->radius_meters] : null,
                    'points' => $points->map(fn ($event) => ['color' => $event->action->color(), 'latitude' => (float) $event->latitude, 'longitude' => (float) $event->longitude, 'label' => $event->action->label().' · '.$event->result->label().' · '.$local($event->device_date)])
                        ->concat($located->map(fn ($evidence) => ['color' => 'secondary', 'latitude' => (float) $evidence->latitude, 'longitude' => (float) $evidence->longitude, 'label' => __('Photo').' · '.$evidence->type->label().' · '.$local($evidence->device_date)]))->values(),
                ]) }}"></div>
            @endif
            <ul class="list-group mb-3">
                @foreach ($order->locationEvents as $event)
                    <li class="list-group-item bg-surface">
                        <i class="fa-solid fa-location-dot text-{{ $event->action->color() }} me-1" aria-hidden="true"></i>{{ $event->action->label() }} · <strong @class(['text-danger' => $event->result === \App\Enums\LocationResultEnum::Outside])>{{ $event->result->label() }}</strong>
                        @if ($event->distance_meters !== null)
                            · {{ round((float) $event->distance_meters) }} m
                        @endif
                        @if ($event->latitude !== null)
                            · <a href="https://www.openstreetmap.org/?mlat={{ $event->latitude }}&mlon={{ $event->longitude }}" target="_blank" rel="noopener noreferrer">@lang('Map')</a>
                        @endif
                        @if ($reason = $event->notValidatedReason($order->workshop))
                            <div class="small text-warning-emphasis"><i class="fa-solid fa-triangle-exclamation me-1"></i>{{ $reason }}</div>
                        @endif
                        <div class="small text-body-secondary">{{ $local($event->device_date) }} {{ $event->comment }}</div>
                    </li>
                @endforeach
            </ul>
        @endif

    </div>
@endsection
