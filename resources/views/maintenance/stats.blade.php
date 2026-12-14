{{-- Resumen en tarjetas: $stats = [[texto, total, icono, color], ...] --}}
<div class="row g-3 mb-3">
    @foreach ($stats as [$label, $total, $icon, $color])
        <div class="col-6 col-lg-3">
            <div class="card bg-surface border rounded-4 h-100">
                <div class="card-body d-flex align-items-center gap-3 p-3">
                    <span class="portal-date rounded-circle bg-{{ $color }}-subtle text-{{ $color }}-emphasis"><i class="fa-solid {{ $icon }}"></i></span>
                    <div class="min-w-0">
                        <div class="h4 fw-semibold mb-0">{{ number_format($total) }}</div>
                        <div class="small text-body-secondary text-break">{{ $label }}</div>
                    </div>
                </div>
            </div>
        </div>
    @endforeach
</div>
