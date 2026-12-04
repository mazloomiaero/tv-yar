<?php

declare(strict_types=1);

namespace Tests\Feature;

use App\Models\Branch;
use App\Models\Skill;
use App\Models\Technician;
use App\Models\User;
use App\Support\RoleName;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Tests\TestCase;

class TechnicianProfileTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        $this->seedRbac();
    }

    public function test_technician_can_view_and_update_own_profile(): void
    {
        $context = $this->technicianContext([
            'username' => '09121234567',
            'mobile' => '09121234567',
            'first_name' => 'علی',
            'last_name' => 'تستی',
            'password' => 'secret',
        ]);

        $this->actingAs($context['user'])
            ->get(route('technician.profile.edit'))
            ->assertOk()
            ->assertSee('پروفایل من')
            ->assertSee($context['branch']->name)
            ->assertSee($context['skill']->name)
            ->assertSee('09121234567');

        $this->actingAs($context['user'])
            ->put(route('technician.profile.update'), [
                'first_name' => 'رضا',
                'last_name' => 'نرگسی',
                'mobile' => '09129876543',
                'password' => 'new-pass',
                'password_confirmation' => 'new-pass',
            ])
            ->assertRedirect(route('technician.profile.edit'))
            ->assertSessionHas('status', 'پروفایل ذخیره شد.');

        $context['user']->refresh();
        $context['technician']->refresh();

        $this->assertSame('رضا', $context['user']->first_name);
        $this->assertSame('نرگسی', $context['user']->last_name);
        $this->assertSame('09129876543', $context['user']->mobile);
        $this->assertSame('09129876543', $context['user']->username);
        $this->assertSame('رضا نرگسی', $context['technician']->name);
        $this->assertTrue(Hash::check('new-pass', $context['user']->password));
        $this->assertSame($context['branch']->id, $context['technician']->branch_id);
    }

    public function test_technician_without_profile_row_gets_not_found(): void
    {
        $user = $this->staffUser(RoleName::Technician, [
            'username' => '09120000000',
            'mobile' => '09120000000',
        ]);

        $this->actingAs($user)
            ->get(route('technician.profile.edit'))
            ->assertNotFound();
    }

    public function test_invalid_mobile_is_rejected(): void
    {
        $context = $this->technicianContext();

        $this->actingAs($context['user'])
            ->from(route('technician.profile.edit'))
            ->put(route('technician.profile.update'), [
                'first_name' => 'رضا',
                'last_name' => 'نرگسی',
                'mobile' => '123',
            ])
            ->assertRedirect(route('technician.profile.edit'))
            ->assertSessionHasErrors('mobile');
    }

    /**
     * @param  array<string, mixed>  $userAttributes
     * @return array{user: User, technician: Technician, branch: Branch, skill: Skill}
     */
    private function technicianContext(array $userAttributes = []): array
    {
        $user = $this->staffUser(RoleName::Technician, array_merge([
            'username' => '09121112233',
            'mobile' => '09121112233',
            'first_name' => 'حمید',
            'last_name' => 'محمدی',
            'password' => 'secret',
        ], $userAttributes));

        $branch = Branch::factory()->create(['name' => 'شعبه مرکزی']);
        $skill = Skill::factory()->create(['name' => 'نصب تلویزیون']);
        $technician = Technician::factory()->create([
            'name' => trim(($user->first_name ?? '').' '.($user->last_name ?? '')),
            'user_id' => $user->id,
            'branch_id' => $branch->id,
        ]);
        $technician->skills()->sync([$skill->id]);

        return [
            'user' => $user,
            'technician' => $technician,
            'branch' => $branch,
            'skill' => $skill,
        ];
    }
}
