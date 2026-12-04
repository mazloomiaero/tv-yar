<?php

declare(strict_types=1);

namespace Tests\Feature;

use App\Support\RoleName;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Tests\TestCase;

class StaffProfileTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        $this->seedRbac();
    }

    public function test_admin_can_view_and_update_own_profile_from_sidebar_route(): void
    {
        $user = $this->staffUser(RoleName::CompanyAdmin, [
            'username' => 'admin.user',
            'first_name' => 'علی',
            'last_name' => 'مدیری',
            'mobile' => '09121112233',
            'password' => 'secret',
        ]);

        $this->actingAs($user)
            ->get(route('admin.profile.edit'))
            ->assertOk()
            ->assertSee('پروفایل من')
            ->assertSee('admin.user');

        $this->actingAs($user)
            ->put(route('admin.profile.update'), [
                'first_name' => 'سارا',
                'last_name' => 'احمدی',
                'mobile' => '09129876543',
                'password' => 'new-pass',
                'password_confirmation' => 'new-pass',
            ])
            ->assertRedirect(route('admin.profile.edit'))
            ->assertSessionHas('status', 'پروفایل ذخیره شد.');

        $user->refresh();

        $this->assertSame('سارا', $user->first_name);
        $this->assertSame('احمدی', $user->last_name);
        $this->assertSame('09129876543', $user->mobile);
        $this->assertSame('admin.user', $user->username);
        $this->assertTrue(Hash::check('new-pass', $user->password));
    }

    public function test_operator_and_customer_profile_routes_are_reachable(): void
    {
        $operator = $this->staffUser(RoleName::Operator, [
            'username' => 'op.user',
            'mobile' => '09120001122',
            'first_name' => 'اپ',
            'last_name' => 'راتور',
        ]);

        $this->actingAs($operator)
            ->get(route('operator.profile.edit'))
            ->assertOk();

        $this->actingAs($operator)
            ->get(route('technical.profile.edit'))
            ->assertForbidden();
    }
}
