{{-- Lo anterior a la fecha no se carga; lo que sigue abierto se muestra siempre. --}}
<form class="row g-2 mb-3" method="get">
    @foreach (request()->except('since') as $name => $value)
        <input type="hidden" name="{{ $name }}" value="{{ $value }}">
    @endforeach
    <div class="col-12 col-md-4 col-lg-3">
        <label class="form-label" for="since">@lang('Show since')</label>
        <input type="date" class="form-control" id="since" name="since" value="{{ $since->toDateString() }}" data-autosubmit>
    </div>
</form>
