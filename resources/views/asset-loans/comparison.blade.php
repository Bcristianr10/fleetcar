{{-- Fotos de salida y de retorno lado a lado, con la lista de revisión y la firma de quien recibió. --}}
@php
    $stages = [\App\Enums\LoanPhotoStageEnum::Departure, \App\Enums\LoanPhotoStageEnum::Return];
@endphp

@if ($loan->photos->isNotEmpty() || $loan->checklistAnswers->isNotEmpty() || $loan->departure_signature_url)
    <div class="card bg-surface border rounded-4 mb-3">
        <div class="card-body">
            <h2 class="h6 fw-semibold">@lang('Departure and return')</h2>
            <div class="row g-3">
                @foreach ($stages as $stage)
                    @php($photos = $loan->photos->where('stage', $stage))
                    <div class="col-12 col-md-6">
                        <div class="small fw-semibold text-uppercase text-body-secondary mb-2">{{ $stage->label() }} <span class="badge rounded-pill bg-body-secondary text-body">{{ $photos->count() }}</span></div>
                        @if ($photos->isEmpty())
                            <p class="text-body-secondary small mb-0">{{ $stage === \App\Enums\LoanPhotoStageEnum::Return && ! $loan->returned_on ? __('Still out.') : __('No photos.') }}</p>
                        @else
                            <div class="row g-2">
                                @foreach ($photos as $photo)
                                    <div class="col-6 col-lg-4">
                                        <a href="{{ route('asset-loans.photo', $photo) }}" target="_blank" rel="noopener">
                                            <img class="img-fluid rounded-3 border w-100" style="aspect-ratio: 4 / 3; object-fit: cover" src="{{ route('asset-loans.photo', $photo) }}" alt="{{ $stage->label() }}" loading="lazy">
                                        </a>
                                    </div>
                                @endforeach
                            </div>
                        @endif
                    </div>
                @endforeach
            </div>

            @if ($loan->checklistAnswers->isNotEmpty())
                <h3 class="h6 fw-semibold mt-4">@lang('Condition of the parts')</h3>
                <ul class="list-group list-group-flush mb-0">
                    @foreach ($loan->checklistAnswers->sortBy(fn ($answer) => $answer->loanChecklistItem->name) as $answer)
                        <li class="list-group-item bg-transparent d-flex flex-wrap justify-content-between gap-2 px-0">
                            <span>{{ $answer->loanChecklistItem->name }}@if ($answer->notes) <span class="d-block small text-body-secondary">{{ $answer->notes }}</span>@endif</span>
                            <span class="badge rounded-pill align-self-start bg-{{ $answer->condition->color() }}-subtle text-{{ $answer->condition->color() }}-emphasis">{{ $answer->condition->label() }}</span>
                        </li>
                    @endforeach
                </ul>
            @endif

            @if ($loan->departure_signature_url)
                <h3 class="h6 fw-semibold mt-4">@lang('Signature of the person receiving the equipment')</h3>
                <img class="img-fluid rounded-3 border bg-white" style="max-height: 8rem" src="{{ route('asset-loans.signature', $loan) }}" alt="@lang('Signature')">
            @endif
        </div>
    </div>
@endif