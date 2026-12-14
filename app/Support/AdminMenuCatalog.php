<?php

declare(strict_types=1);

namespace App\Support;

/**
 * Fixed catalog of admin sidebar destinations.
 * Custom menus reorder/nest/rename these and may also add custom: links.
 */
final class AdminMenuCatalog
{
    public const CUSTOMIZE_KEY = 'menu_customize';

    public const CUSTOM_PREFIX = 'custom:';

    public static function isCustomKey(string $key): bool
    {
        return str_starts_with($key, self::CUSTOM_PREFIX);
    }

    public static function isValidCustomKey(string $key): bool
    {
        return (bool) preg_match('/^custom:[a-zA-Z0-9_-]{6,40}$/', $key);
    }

    /**
     * @return list<array{key: string, label: string, route: string, active: string}>
     */
    public static function items(): array
    {
        return [
            ['key' => 'dashboard', 'label' => 'داشبورد', 'route' => 'admin.dashboard', 'active' => 'admin.dashboard'],
            ['key' => 'staff', 'label' => 'کارکنان', 'route' => 'admin.staff.index', 'active' => 'admin.staff.*'],
            ['key' => 'roles', 'label' => 'دسترسی نقش‌ها', 'route' => 'admin.roles.index', 'active' => 'admin.roles.*'],
            ['key' => 'security', 'label' => 'امنیت سایت', 'route' => 'admin.security.edit', 'active' => 'admin.security.*'],
            ['key' => 'customers', 'label' => 'مشتریان', 'route' => 'admin.customers.search', 'active' => 'admin.customers.*'],
            ['key' => 'service_requests', 'label' => 'همه درخواست‌ها', 'route' => 'admin.service-requests.index', 'active' => 'admin.service-requests.*'],
            ['key' => 'calendar', 'label' => 'ارجاع تکنسین', 'route' => 'admin.calendar', 'active' => 'admin.calendar'],
            ['key' => 'feedback', 'label' => 'بازخوردها', 'route' => 'admin.feedback.index', 'active' => 'admin.feedback.*'],
            ['key' => 'service_reports', 'label' => 'گزارش‌های خدمت', 'route' => 'admin.service-reports.index', 'active' => 'admin.service-reports.*'],
            ['key' => 'device_types', 'label' => 'انواع دستگاه', 'route' => 'admin.device-types.index', 'active' => 'admin.device-types.*'],
            ['key' => 'brands', 'label' => 'برندها', 'route' => 'admin.brands.index', 'active' => 'admin.brands.*'],
            ['key' => 'service_types', 'label' => 'انواع خدمات', 'route' => 'admin.service-types.index', 'active' => 'admin.service-types.*'],
            ['key' => 'service_statuses', 'label' => 'وضعیت‌های خدمت', 'route' => 'admin.service-statuses.index', 'active' => 'admin.service-statuses.*'],
            ['key' => 'custom_fields', 'label' => 'فیلدهای سفارشی', 'route' => 'admin.custom-fields.index', 'active' => 'admin.custom-fields.*'],
            ['key' => 'skills', 'label' => 'مهارت‌ها', 'route' => 'admin.skills.index', 'active' => 'admin.skills.*'],
            ['key' => 'branches', 'label' => 'شعب', 'route' => 'admin.branches.index', 'active' => 'admin.branches.*'],
            ['key' => 'technicians', 'label' => 'تکنسین‌ها', 'route' => 'admin.technicians.index', 'active' => 'admin.technicians.*'],
            ['key' => 'parts', 'label' => 'کاتالوگ قطعات', 'route' => 'admin.parts.index', 'active' => 'admin.parts.*'],
            ['key' => 'sms_settings', 'label' => 'تنظیمات پیامک', 'route' => 'admin.sms-settings.edit', 'active' => 'admin.sms-settings.*'],
            ['key' => 'sms_messages', 'label' => 'تاریخچه پیامک', 'route' => 'admin.sms-messages.index', 'active' => 'admin.sms-messages.*'],
            ['key' => 'auth_branding', 'label' => 'متن صفحه ورود', 'route' => 'admin.auth-branding.edit', 'active' => 'admin.auth-branding.*'],
            ['key' => 'website_intake', 'label' => 'API فرم وب‌سایت', 'route' => 'admin.website-intake.edit', 'active' => 'admin.website-intake.*'],
            [
                'key' => self::CUSTOMIZE_KEY,
                'label' => 'سفارشی‌سازی منو',
                'route' => 'admin.menu.edit',
                'active' => 'admin.menu.*',
            ],
        ];
    }

    /**
     * @return array<string, array{key: string, label: string, route: string, active: string}>
     */
    public static function keyed(): array
    {
        $map = [];
        foreach (self::items() as $item) {
            $map[$item['key']] = $item;
        }

        return $map;
    }

    /**
     * @return list<string>
     */
    public static function keys(): array
    {
        return array_column(self::items(), 'key');
    }
}
