<?php

declare(strict_types=1);

namespace Tests\Feature;

use App\Models\Permission;
use App\Models\Role;
use App\Support\PermissionName;
use App\Support\RoleName;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class RoleAccessTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        $this->seedRbac();
    }

    public function test_admin_can_update_operator_permissions(): void
    {
        $admin = $this->staffUser(RoleName::CompanyAdmin);
        $role = Role::query()->where('name', RoleName::Operator->value)->firstOrFail();
        $permissionId = Permission::query()->where('name', PermissionName::FeedbackView->value)->value('id');

        $this->actingAs($admin)
            ->put(route('admin.roles.update', $role), [
                'permissions' => [
                    PermissionName::CustomersView->value,
                    PermissionName::RequestsView->value,
                ],
            ])
            ->assertRedirect(route('admin.roles.edit', $role));

        $role->refresh();
        $this->assertTrue($role->permissions()->where('permissions.name', PermissionName::CustomersView->value)->exists());
        $this->assertFalse($role->permissions()->whereKey($permissionId)->exists());
    }

    public function test_company_admin_role_stays_fully_permissioned(): void
    {
        $admin = $this->staffUser(RoleName::CompanyAdmin);
        $role = Role::query()->where('name', RoleName::CompanyAdmin->value)->firstOrFail();

        $this->actingAs($admin)
            ->put(route('admin.roles.update', $role), [
                'permissions' => [PermissionName::CustomersView->value],
            ])
            ->assertRedirect(route('admin.roles.edit', $role));

        $this->assertSame(
            count(PermissionName::values()),
            $role->permissions()->count(),
        );
    }

    public function test_operator_cannot_open_role_access_pages(): void
    {
        $operator = $this->staffUser(RoleName::Operator);

        $this->actingAs($operator)
            ->get(route('admin.roles.index'))
            ->assertForbidden();
    }
}
