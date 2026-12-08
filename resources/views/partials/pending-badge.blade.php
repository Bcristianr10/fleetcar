@if ($count > 0)
    <span class="badge rounded-pill text-bg-danger {{ $class }}">{{ min($count, 99) }}</span>
@endif
