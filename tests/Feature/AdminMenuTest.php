<?php

declare(strict_types=1);

namespace Tests\Feature;

use App\Support\AdminMenuCatalog;
use App\Support\AdminMenuStore;
use App\Support\RoleName;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class AdminMenuTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        $this->seedRbac();
        Storage::fake('local');
    }

    public function test_admin_can_save_nested_menu_order(): void
    {
        $admin = $this->staffUser(RoleName::CompanyAdmin);

        $this->actingAs($admin)
            ->put(route('admin.menu.update'), [
                'tree' => json_encode([
                    [
                        'key' => 'dashboard',
                        'label' => 'خانه',
                        'children' => [],
                    ],
                    [
                        'key' => 'service_types',
                        'label' => 'کاتالوگ',
                        'children' => [
                            ['key' => 'brands', 'label' => null, 'children' => []],
                            ['key' => 'device_types', 'label' => 'انواع', 'children' => []],
                        ],
                    ],
                ], JSON_THROW_ON_ERROR),
            ])
            ->assertRedirect(route('admin.menu.edit'));

        $tree = app(AdminMenuStore::class)->tree();
        $this->assertSame('dashboard', $tree[0]['key']);
        $this->assertSame('خانه', $tree[0]['label']);
        $this->assertSame('service_types', $tree[1]['key']);
        $this->assertCount(2, $tree[1]['children']);
        $this->assertSame('brands', $tree[1]['children'][0]['key']);
    }

    public function test_customize_link_always_appears_at_end_of_navigation(): void
    {
        $admin = $this->staffUser(RoleName::CompanyAdmin);
        $nav = app(AdminMenuStore::class)->navigation();
        $last = $nav[array_key_last($nav)];

        $this->assertSame(AdminMenuCatalog::CUSTOMIZE_KEY, $last['key']);
        $this->assertTrue(collect($nav)->contains(fn (array $item): bool => $item['key'] === 'service_reports'));

        $this->actingAs($admin)
            ->get(route('admin.menu.edit'))
            ->assertOk()
            ->assertSee('سفارشی‌سازی منو');
    }

    public function test_saved_menu_without_service_reports_still_shows_it_in_navigation(): void
    {
        app(AdminMenuStore::class)->save([
            [
                'key' => 'dashboard',
                'label' => null,
                'url' => null,
                'children' => [],
            ],
        ]);

        $nav = app(AdminMenuStore::class)->navigation();
        $keys = collect($nav)->pluck('key')->all();

        $this->assertContains('dashboard', $keys);
        $this->assertContains('service_reports', $keys);
        $this->assertSame(AdminMenuCatalog::CUSTOMIZE_KEY, $keys[array_key_last($keys)]);
    }

    public function test_admin_can_add_custom_menu_link(): void
    {
        $admin = $this->staffUser(RoleName::CompanyAdmin);

        $this->actingAs($admin)
            ->put(route('admin.menu.update'), [
                'tree' => json_encode([
                    [
                        'key' => 'dashboard',
                        'label' => null,
                        'url' => null,
                        'children' => [],
                    ],
                    [
                        'key' => 'custom:reports01',
                        'label' => 'گزارش مدیریتی',
                        'url' => '/admin/staff',
                        'children' => [],
                    ],
                ], JSON_THROW_ON_ERROR),
            ])
            ->assertRedirect(route('admin.menu.edit'));

        $tree = app(AdminMenuStore::class)->tree();
        $this->assertSame('custom:reports01', $tree[1]['key']);
        $this->assertSame('گزارش مدیریتی', $tree[1]['label']);
        $this->assertSame('/admin/staff', $tree[1]['url']);

        $nav = app(AdminMenuStore::class)->navigation();
        $custom = collect($nav)->firstWhere('key', 'custom:reports01');
        $this->assertNotNull($custom);
        $this->assertSame('گزارش مدیریتی', $custom['label']);
        $this->assertSame('/admin/staff', $custom['href']);
    }

    public function test_custom_menu_rejects_dangerous_urls(): void
    {
        $admin = $this->staffUser(RoleName::CompanyAdmin);

        $this->actingAs($admin)
            ->put(route('admin.menu.update'), [
                'tree' => json_encode([
                    [
                        'key' => 'custom:evil001',
                        'label' => 'بد',
                        'url' => 'javascript:alert(1)',
                        'children' => [],
                    ],
                ], JSON_THROW_ON_ERROR),
            ])
            ->assertRedirect(route('admin.menu.edit'));

        $this->assertSame([], app(AdminMenuStore::class)->tree());
    }

    public function test_operator_cannot_edit_admin_menu(): void
    {
        $operator = $this->staffUser(RoleName::Operator);

        $this->actingAs($operator)
            ->get(route('admin.menu.edit'))
            ->assertForbidden();
    }
}
