@extends('layouts.home')

@section('contenido')
    <div class="container-fluid px-3 px-lg-4 py-4">
        @include('partials.page-header', ['title' => __('Scan'), 'subtitle' => __('Read the code of a vehicle, batch or item.')])

        <div class="row">
            <div class="col-12 col-md-8 col-lg-6">
                <form method="get" action="{{ route('scan.index') }}" class="mb-3" data-scan-form data-scan-error="@lang('The camera could not be opened.')">
                    <div data-scan-area></div>
                    <label class="form-label" for="code">@lang('Code')</label>
                    <div class="input-group">
                        <input type="text" class="form-control" id="code" name="code" value="{{ $code }}" autocapitalize="characters" autocomplete="off" required>
                        <button type="submit" class="btn btn-outline-primary portal-icon-btn" aria-label="@lang('Search')"><i class="fa-solid fa-magnifying-glass"></i></button>
                    </div>
                    <button type="button" class="btn btn-primary portal-icon-btn w-100 mt-2" data-scan-camera><i class="fa-solid fa-camera me-1"></i>@lang('Open camera')</button>
                </form>

                @if ($code !== '' && ! $scan)
                    <div class="alert alert-warning">@lang('No record has that code.')</div>
                @endif

                @if ($scan)
                    <div class="card bg-surface border rounded-4 mb-3">
                        <div class="card-body">
                            <div class="small text-body-secondary">{{ $scan->type->label() }}</div>
                            @if ($scan->type === \App\Enums\ScanCodeTypeEnum::Vehicle)
                                <div class="h5 mb-1">{{ $record->plate }}</div>
                                <div class="mb-2">{{ number_format($record->current_km) }} km</div>
                                @can(\App\Enums\PermissionsEnum::ViewVehicles->value)
                                    <a class="btn btn-outline-primary portal-icon-btn" href="{{ route('vehicles.history', $record) }}">@lang('Vehicle history')</a>
                                @endcan
                            @else
                                <div class="h5 mb-0">{{ $scan->type === \App\Enums\ScanCodeTypeEnum::Batch ? $record->purchaseOrderLine->item->name.' · #'.$record->id : $record->name }}</div>
                            @endif
                        </div>
                    </div>

                    @if ($scan->type !== \App\Enums\ScanCodeTypeEnum::Vehicle)
                        <ul class="list-group">
                            @forelse ($stocks as $stock)
                                <li class="list-group-item bg-surface d-flex justify-content-between gap-2">
                                    <span>{{ $stock->workshop->name }} · {{ $stock->company->name }}<span class="d-block small text-body-secondary">#{{ $stock->batch_id }}</span></span>
                                    <span class="text-nowrap">{{ (float) $stock->available_quantity }} {{ $stock->batch->purchaseOrderLine->item->unit }}</span>
                                </li>
                            @empty
                                <li class="list-group-item bg-surface text-body-secondary">@lang('No stock available.')</li>
                            @endforelse
                        </ul>
                    @endif
                @endif
            </div>
        </div>
    </div>
@endsection
