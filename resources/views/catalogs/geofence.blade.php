<div data-geofence
    data-not-found="@lang('No place matches that search.')" data-search-failed="@lang('The search is not available right now.')" data-location-failed="@lang('Could not get your location.')">
    <h2 class="h6 fw-semibold">@lang('Location on the map')</h2>
    <p class="small text-body-secondary">@lang('Tap the map or drag the pin. The solid circle is the radius and the dashed one adds the tolerance.')</p>

    <div class="input-group mb-2">
        <input type="search" class="form-control" placeholder="@lang('Search address or place')" aria-label="@lang('Search address or place')" data-geofence-query>
        <button type="button" class="btn btn-outline-primary portal-icon-btn" data-geofence-search aria-label="@lang('Search')" title="@lang('Search')"><i class="fa-solid fa-magnifying-glass"></i></button>
        <button type="button" class="btn btn-outline-primary portal-icon-btn" data-geofence-locate aria-label="@lang('Use my location')" title="@lang('Use my location')"><i class="fa-solid fa-location-crosshairs"></i></button>
    </div>
    <div class="alert alert-warning py-2 small d-none" role="alert" data-geofence-error></div>
    @if ($errors->has('latitude') || $errors->has('longitude'))
        <div class="alert alert-danger py-2 small" role="alert">{{ $errors->first('latitude') ?: $errors->first('longitude') }}</div>
    @endif

    <div class="portal-map rounded-3 border mb-3" data-geofence-map></div>

    <label class="form-label d-flex justify-content-between" for="geofence-radius">
        <span>@lang('Radius (meters)')</span><strong data-geofence-label></strong>
    </label>
    <input type="range" class="form-range portal-icon-btn" id="geofence-radius" min="10" max="1000" step="10" data-geofence-radius>
</div>
