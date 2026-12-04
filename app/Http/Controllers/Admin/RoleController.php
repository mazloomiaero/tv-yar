<?php

declare(strict_types=1);

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\UpdateRolePermissionsRequest;
use App\Models\Permission;
use App\Models\Role;
use App\Support\PermissionName;
use App\Support\RoleName;
use Illuminate\Contracts\View\View;
use Illuminate\Http\RedirectResponse;

class RoleController extends Controller
{
    public function index(): View
    {
        $roles = Role::query()
            ->whereIn('name', RoleName::values())
            ->withCount('permissions')
            ->orderBy('id')
            ->get();

        return view('admin.roles.index', [
            'title' => 'دسترسی نقش‌ها',
            'roles' => $roles,
        ]);
    }

    public function edit(Role $role): View
    {
        abort_unless(in_array($role->name, RoleName::values(), true), 404);

        $role->load('permissions');
        $permissions = Permission::query()
            ->whereIn('name', PermissionName::values())
            ->orderBy('name')
            ->get()
            ->groupBy(fn (Permission $permission): string => explode('.', $permission->name)[0] ?? 'other');

        return view('admin.roles.edit', [
            'title' => 'ویرایش دسترسی',
            'role' => $role,
            'permissionGroups' => $permissions,
            'selected' => $role->permissions->pluck('name')->all(),
            'locked' => $role->name === RoleName::CompanyAdmin->value,
        ]);
    }

    public function update(UpdateRolePermissionsRequest $request, Role $role): RedirectResponse
    {
        abort_unless(in_array($role->name, RoleName::values(), true), 404);

        if ($role->name === RoleName::CompanyAdmin->value) {
            $role->permissions()->sync(Permission::query()->whereIn('name', PermissionName::values())->pluck('id'));

            return redirect()
                ->route('admin.roles.edit', $role)
                ->with('status', 'دسترسی مدیر شرکت همیشه کامل است.');
        }

        $names = $request->validated('permissions') ?? [];
        $ids = Permission::query()
            ->whereIn('name', $names)
            ->whereIn('name', PermissionName::values())
            ->pluck('id');

        $role->permissions()->sync($ids);

        return redirect()
            ->route('admin.roles.edit', $role)
            ->with('status', 'دسترسی نقش ذخیره شد.');
    }
}
