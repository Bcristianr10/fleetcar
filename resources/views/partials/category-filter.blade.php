{{-- Filtro de la segmentación de flota; conserva el resto de la consulta. --}}
<form class="row g-2 mb-3" method="get">
    @foreach (request()->except('category') as $name => $value)
        @if (is_string($value))
            <input type="hidden" name="{{ $name }}" value="{{ $value }}">
        @endif
    @endforeach
    <div class="col-12 col-md-4 col-lg-3">
        <label class="form-label" for="category">@lang('Category')</label>
        <select class="form-select" id="category" name="category" data-autosubmit>
            <option value="">@lang('All')</option>
            @foreach (\App\Enums\AssetCategoryEnum::options() + ['UNSET' => __('Uncategorized')] as $value => $text)
                <option value="{{ $value }}" @selected(request('category') === $value)>{{ $text }}</option>
            @endforeach
        </select>
    </div>
</form>
