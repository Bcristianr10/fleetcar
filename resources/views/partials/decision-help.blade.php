{{-- Por qué hay algo pendiente y qué cambia con cada decisión. --}}
<div class="card bg-body-tertiary border rounded-4 mb-3">
    <div class="card-body row g-3 small p-3">
        @foreach ([
            [__('Why it is here'), $why, 'fa-circle-question', 'text-primary'],
            [$approveTitle ?? __('If you approve'), $approve, 'fa-check', 'text-success'],
            [$rejectTitle ?? __('If you reject'), $reject, 'fa-xmark', 'text-danger'],
        ] as [$heading, $text, $icon, $color])
            <div class="col-12 col-md-4">
                <div class="fw-semibold mb-1"><i class="fa-solid {{ $icon }} {{ $color }} me-1"></i>{{ $heading }}</div>
                <div class="text-body-secondary">{{ $text }}</div>
            </div>
        @endforeach
    </div>
</div>
