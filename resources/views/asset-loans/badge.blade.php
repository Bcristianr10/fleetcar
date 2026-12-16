@php
    [$color, $icon, $text] = match (true) {
        $loan->returned_on !== null => ['success', 'fa-check', __('Returned')],
        $loan->isOverdue() => ['danger', 'fa-triangle-exclamation', __('Overdue')],
        $loan->expected_return_on->lte(today()->addDays(3)) => ['warning', 'fa-clock', __('Due soon')],
        default => ['primary', 'fa-right-from-bracket', __('Out')],
    };
@endphp
<span class="badge rounded-pill bg-{{ $color }}-subtle text-{{ $color }}-emphasis"><i class="fa-solid {{ $icon }} me-1"></i>{{ $text }}</span>
