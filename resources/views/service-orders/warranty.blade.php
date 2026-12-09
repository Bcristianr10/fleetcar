@extends('layouts.home')

@section('contenido')
    @php($external = $serviceRequest->externalService)
    @php($canDelete = auth()->user()->can(\App\Enums\PermissionsEnum::ManageVehicles->value))
    <div class="container-fluid px-3 px-lg-4 py-4">
        @include('partials.page-header', ['title' => __('Warranty service'), 'subtitle' => $serviceRequest->vehicle->plate.' · '.$external->agency])

        <div class="card bg-surface border rounded-4 mb-3">
            <dl class="card-body row g-3 mb-0">
                @foreach ([__('Date') => $external->date->format('d/m/Y'), __('Type') => $serviceRequest->type->label(), __('Current km') => number_format($serviceRequest->mileage),
                    __('Mechanics') => $serviceRequest->mechanic->name, __('Cost') => \App\Models\SystemSetting::money($external->cost), __('Detail') => $external->details ?? '—'] as $label => $value)
                    <div class="col-6 col-md-4">
                        <dt class="small text-body-secondary fw-normal">{{ $label }}</dt>
                        <dd class="fw-medium mb-0 text-break">{{ $value }}</dd>
                    </div>
                @endforeach
            </dl>
        </div>

        <h2 class="h6 fw-semibold">@lang('Attachments')</h2>
        <ul class="list-group mb-3">
            @forelse ($external->files as $file)
                <li class="list-group-item bg-surface d-flex align-items-center justify-content-between gap-2">
                    <a class="portal-icon-btn d-inline-flex align-items-center gap-2 text-break" href="{{ route('service-orders.warranty-file', $file) }}" target="_blank">
                        <i class="fa-solid fa-paperclip"></i>{{ $file->name }}
                    </a>
                    @if ($canDelete)
                        <form method="post" action="{{ route('service-orders.warranty-file.destroy', $file) }}" data-confirm="{{ __('Delete ":name"? This cannot be undone.', ['name' => $file->name]) }}" data-confirm-button="@lang('Delete')">
                            @csrf
                            @method('delete')
                            <button type="submit" class="btn btn-sm portal-action portal-action-danger" aria-label="@lang('Delete')" title="@lang('Delete')"><i class="fa-solid fa-trash"></i></button>
                        </form>
                    @endif
                </li>
            @empty
                <li class="list-group-item bg-surface text-body-secondary">@lang('No attachments yet.')</li>
            @endforelse
        </ul>

        <form method="post" action="{{ route('service-orders.warranty-files', $serviceRequest) }}" enctype="multipart/form-data" class="mb-3">
            @csrf
            <label class="form-label" for="file">@lang('File') (PDF, JPG, PNG)</label>
            <div class="d-grid d-md-flex gap-2">
                <input type="file" class="form-control @error('file') is-invalid @enderror" id="file" name="file" accept=".pdf,.jpg,.jpeg,.png,.webp" required>
                <button type="submit" class="btn btn-primary portal-icon-btn text-nowrap"><i class="fa-solid fa-upload me-1"></i>@lang('Upload')</button>
            </div>
            @error('file')
                <div class="text-danger small mt-1">{{ $message }}</div>
            @enderror
        </form>

        <a class="btn btn-link portal-icon-btn" href="{{ route('service-orders.index') }}">@lang('Back')</a>
    </div>
@endsection
