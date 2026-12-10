@extends('layouts.home')

@section('contenido')
    <div class="container-fluid px-3 px-lg-4 py-4">
        @include('partials.page-header', ['title' => __('Permissions'), 'backUrl' => route('menu.show', 'administration'), 'subtitle' => __('The administrator role always keeps all permissions.')])

        <form method="post" action="{{ route('permissions.update') }}">
            @csrf
            @method('put')

            <div class="card bg-surface border rounded-4 mb-3">
                <div class="card-body table-responsive p-3">
                    <table class="table table-hover align-middle mb-0">
                        <thead>
                            <tr>
                                <th>@lang('Permission')</th>
                                @foreach ($roles as $role)
                                    <th class="text-center small">{{ \App\Enums\RolesEnum::tryFrom($role->name)?->label() ?? $role->name }}</th>
                                @endforeach
                            </tr>
                        </thead>
                        <tbody>
                            @foreach ($permissions as $permission)
                                @php($label = \App\Enums\PermissionsEnum::tryFrom($permission->name)?->label() ?? $permission->name)
                                <tr>
                                    <td>{{ $label }}</td>
                                    @foreach ($roles as $role)
                                        <td class="text-center p-0">
                                            <label class="portal-icon-btn d-inline-flex align-items-center justify-content-center">
                                                <input type="checkbox" class="form-check-input m-0" name="matrix[{{ $role->id }}][]" value="{{ $permission->id }}"
                                                    aria-label="{{ $label }} · {{ \App\Enums\RolesEnum::tryFrom($role->name)?->label() ?? $role->name }}"
                                                    @checked($role->name === \App\Enums\RolesEnum::Admin->value || $role->permissions->contains($permission))
                                                    @disabled($role->name === \App\Enums\RolesEnum::Admin->value)>
                                            </label>
                                        </td>
                                    @endforeach
                                </tr>
                            @endforeach
                        </tbody>
                    </table>
                </div>
            </div>

            <div class="d-grid d-md-flex justify-content-md-end">
                <button type="submit" class="btn btn-primary portal-icon-btn">@lang('Save')</button>
            </div>
        </form>
    </div>
@endsection
