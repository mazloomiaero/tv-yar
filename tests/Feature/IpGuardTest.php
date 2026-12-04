<?php

declare(strict_types=1);

namespace Tests\Feature;

use App\Support\IpGuardSettingsStore;
use App\Support\RoleName;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class IpGuardTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        $this->seedRbac();
        Storage::fake('local');
    }

    public function test_blocked_ip_receives_forbidden_response(): void
    {
        $store = app(IpGuardSettingsStore::class);
        $store->block('203.0.113.50', 'manual test', 'manual');

        $this->withServerVariables(['REMOTE_ADDR' => '203.0.113.50'])
            ->get(route('login'))
            ->assertForbidden();
    }

    public function test_admin_can_block_and_release_ip(): void
    {
        $admin = $this->staffUser(RoleName::CompanyAdmin);

        $this->actingAs($admin)
            ->post(route('admin.security.ips.store'), [
                'ip' => '198.51.100.10',
                'reason' => 'spam',
            ])
            ->assertRedirect(route('admin.security.edit'));

        $this->assertTrue(app(IpGuardSettingsStore::class)->isBlocked('198.51.100.10'));

        $this->actingAs($admin)
            ->delete(route('admin.security.ips.destroy'), [
                'ip' => '198.51.100.10',
            ])
            ->assertRedirect(route('admin.security.edit'));

        $this->assertFalse(app(IpGuardSettingsStore::class)->isBlocked('198.51.100.10'));
    }

    public function test_admin_can_save_auto_block_rules(): void
    {
        $admin = $this->staffUser(RoleName::CompanyAdmin);

        $this->actingAs($admin)
            ->put(route('admin.security.rules.update'), [
                'paths' => "/wp-admin\n/xmlrpc.php",
                'password_attempts' => 3,
                'usernames' => "admin\nroot",
            ])
            ->assertRedirect(route('admin.security.edit'));

        $settings = app(IpGuardSettingsStore::class)->resolved();
        $this->assertSame(['/wp-admin', '/xmlrpc.php'], $settings['paths']);
        $this->assertSame(3, $settings['password_attempts']);
        $this->assertSame(['admin', 'root'], $settings['usernames']);
    }

    public function test_forbidden_path_blocks_visitor_ip(): void
    {
        $store = app(IpGuardSettingsStore::class);
        $store->saveRules([
            'paths' => "/probe-path\n",
            'password_attempts' => 0,
            'usernames' => '',
        ]);

        $this->withServerVariables(['REMOTE_ADDR' => '203.0.113.77'])
            ->get('/probe-path')
            ->assertForbidden();

        $this->assertTrue($store->isBlocked('203.0.113.77'));
    }
}
