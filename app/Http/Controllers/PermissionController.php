<?php

namespace App\Http\Controllers;

use App\Enums\ActivityActionEnum;
use App\Enums\RolesEnum;
use App\Models\ActivityLog;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\View\View;
use Spatie\Permission\Models\Permission;
use Spatie\Permission\Models\Role;

/** Matriz de permisos por rol. El administrador siempre conserva todos. */
class PermissionController extends Controller
{
    public function index(): View
    {
        return view('admin.permissions', [
            'roles' => Role::with('permissions')->orderBy('id')->get(),
            'permissions' => Permission::orderBy('id')->get(),
        ]);
    }

    public function update(Request $request): RedirectResponse
    {
        $matrix = $request->validate([
            'matrix' => ['nullable', 'array'],
            'matrix.*' => ['array'],
            'matrix.*.*' => ['integer', 'exists:permissions,id'],
        ])['matrix'] ?? [];

        DB::transaction(function () use ($matrix): void {
            Role::with('permissions')->where('name', '!=', RolesEnum::Admin->value)->get()->each(function (Role $role) use ($matrix): void {
                $old = $role->permissions->pluck('name')->sort()->values()->all();
                $role->syncPermissions(Permission::findMany($matrix[$role->id] ?? []));
                $new = $role->permissions()->pluck('name')->sort()->values()->all();

                if ($old !== $new) {
                    ActivityLog::record($role, ActivityActionEnum::Update, ['permissions' => $old], ['permissions' => $new]);
                }
            });
        });

        return to_route('permissions.index')->with('success', __('Saved successfully.'));
    }
}
