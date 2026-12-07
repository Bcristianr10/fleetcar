@if (session('success'))
    <div class="alert alert-success alert-dismissible fade show mx-3 mx-lg-4 mt-3 mb-0" role="alert">
        <i class="fa-solid fa-circle-check me-2"></i>{{ session('success') }}
        <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="@lang('Close')"></button>
    </div>
@endif
@if ($errors->any())
    <div class="alert alert-danger mx-3 mx-lg-4 mt-3 mb-0" role="alert">
        <ul class="mb-0 ps-3">
            @foreach ($errors->all() as $error)
                <li>{{ $error }}</li>
            @endforeach
        </ul>
    </div>
@endif
