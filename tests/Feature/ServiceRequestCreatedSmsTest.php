<?php

declare(strict_types=1);

namespace Tests\Feature;

use App\Jobs\SendSmsJob;
use App\Models\Customer;
use App\Models\ServiceRequest;
use App\Models\User;
use App\Notifications\ServiceRequestCreatedNotification;
use App\Support\FarazSmsCredentialsStore;
use App\Support\OperationalSmsSettingsStore;
use App\Support\RoleName;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class ServiceRequestCreatedSmsTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        $this->seedRbac();
        Storage::fake('local');
        config()->set('services.farazsms.base_url', 'https://api.iranpayamak.com');
        config()->set('services.farazsms.api_key', '');
        config()->set('services.farazsms.pattern_code', '');
        config()->set('services.farazsms.line_number', '90008361');
    }

    public function test_admin_can_save_operational_sms_settings(): void
    {
        Http::fake([
            'api.iranpayamak.com/ws/v1/account/balance' => Http::response([
                'status' => 'success',
                'data' => ['credit' => 10],
            ], 200),
        ]);

        $manager = $this->staffUser(RoleName::CompanyAdmin, [
            'mobile' => '09121110000',
        ]);

        $this->actingAs($manager)
            ->put(route('admin.sms-settings.update'), [
                'pattern_code' => 'OTP1',
                'otp_param' => 'code',
                'line_number' => '90008361',
                'operational_enabled' => '1',
                'request_created_send_to_customer' => '1',
                'request_created_customer_pattern_code' => 'CUST-PAT',
                'request_created_send_to_managers' => '1',
                'request_created_manager_pattern_code' => 'MGR-PAT',
                'request_created_manager_user_ids' => [$manager->id],
            ])
            ->assertRedirect(route('admin.sms-settings.edit'));

        $settings = app(OperationalSmsSettingsStore::class)->resolved();

        $this->assertTrue($settings['enabled']);
        $this->assertTrue($settings['request_created']['send_to_customer']);
        $this->assertSame('CUST-PAT', $settings['request_created']['customer_pattern_code']);
        $this->assertTrue($settings['request_created']['send_to_managers']);
        $this->assertSame('MGR-PAT', $settings['request_created']['manager_pattern_code']);
        $this->assertSame([(int) $manager->id], $settings['request_created']['manager_user_ids']);
    }

    public function test_send_sms_job_sends_customer_and_manager_patterns_for_created_request(): void
    {
        Http::fake([
            'api.iranpayamak.com/ws/v1/sms/pattern' => Http::response(['status' => 'success'], 201),
        ]);

        app(FarazSmsCredentialsStore::class)->update([
            'api_key' => 'faraz-key',
            'line_number' => '90008361',
        ]);

        $manager = $this->staffUser(RoleName::CompanyAdmin, ['mobile' => '09123334455']);
        app(OperationalSmsSettingsStore::class)->update([
            'enabled' => true,
            'request_created' => [
                'send_to_customer' => true,
                'customer_pattern_code' => 'CUST-PAT',
                'send_to_managers' => true,
                'manager_pattern_code' => 'MGR-PAT',
                'manager_user_ids' => [(int) $manager->id],
            ],
        ]);

        $customer = Customer::factory()->create([
            'first_name' => 'Ali',
            'last_name' => 'Rezaei',
            'mobile' => '09120001122',
        ]);
        $serviceRequest = ServiceRequest::factory()->create([
            'customer_id' => $customer->id,
            'request_number' => 'SR-1405-000001',
        ]);

        app()->call([
            new SendSmsJob(ServiceRequestCreatedNotification::NAME, (int) $serviceRequest->id),
            'handle',
        ]);

        Http::assertSentCount(2);
        Http::assertSent(function ($request) use ($customer, $serviceRequest): bool {
            $data = $request->data();

            return ($data['code'] ?? null) === 'CUST-PAT'
                && ($data['recipient'] ?? null) === $customer->mobile
                && ($data['attributes']['full_name'] ?? null) === 'Ali Rezaei'
                && ($data['attributes']['number_req'] ?? null) === $serviceRequest->request_number;
        });
        Http::assertSent(function ($request) use ($manager, $serviceRequest): bool {
            $data = $request->data();

            return ($data['code'] ?? null) === 'MGR-PAT'
                && ($data['recipient'] ?? null) === $manager->mobile
                && ($data['attributes']['full_name'] ?? null) === 'Ali Rezaei'
                && ($data['attributes']['number_req'] ?? null) === $serviceRequest->request_number;
        });
    }

    public function test_send_sms_job_skips_when_operational_sms_disabled(): void
    {
        Http::fake();

        app(FarazSmsCredentialsStore::class)->update(['api_key' => 'faraz-key']);
        app(OperationalSmsSettingsStore::class)->update(['enabled' => false]);

        $serviceRequest = ServiceRequest::factory()->create();

        app()->call([
            new SendSmsJob(ServiceRequestCreatedNotification::NAME, (int) $serviceRequest->id),
            'handle',
        ]);

        Http::assertNothingSent();
    }

    public function test_send_sms_job_skips_customer_when_mobile_empty(): void
    {
        Http::fake([
            'api.iranpayamak.com/ws/v1/sms/pattern' => Http::response(['status' => 'success'], 201),
        ]);

        app(FarazSmsCredentialsStore::class)->update(['api_key' => 'faraz-key']);
        app(OperationalSmsSettingsStore::class)->update([
            'enabled' => true,
            'request_created' => [
                'send_to_customer' => true,
                'customer_pattern_code' => 'CUST-PAT',
                'send_to_managers' => false,
                'manager_pattern_code' => '',
                'manager_user_ids' => [],
            ],
        ]);

        $customer = Customer::factory()->create(['mobile' => '']);
        $serviceRequest = ServiceRequest::factory()->create(['customer_id' => $customer->id]);

        app()->call([
            new SendSmsJob(ServiceRequestCreatedNotification::NAME, (int) $serviceRequest->id),
            'handle',
        ]);

        Http::assertNothingSent();
    }

    public function test_admin_save_enables_manager_send_when_recipients_and_pattern_set(): void
    {
        Http::fake([
            'api.iranpayamak.com/ws/v1/account/balance' => Http::response([
                'status' => 'success',
                'data' => ['credit' => 10],
            ], 200),
        ]);

        $manager = $this->staffUser(RoleName::CompanyAdmin, ['mobile' => '09121110000']);

        $this->actingAs($manager)
            ->put(route('admin.sms-settings.update'), [
                'pattern_code' => 'OTP1',
                'otp_param' => 'code',
                'line_number' => '90008361',
                'operational_enabled' => '1',
                // Intentionally omit request_created_send_to_managers checkbox.
                'request_created_manager_pattern_code' => 'MGR-PAT',
                'request_created_manager_user_ids' => [$manager->id],
                'request_created_customer_pattern_code' => 'CUST-PAT',
            ])
            ->assertRedirect(route('admin.sms-settings.edit'));

        $settings = app(OperationalSmsSettingsStore::class)->resolved();
        $this->assertTrue($settings['request_created']['send_to_managers']);
        $this->assertTrue($settings['request_created']['send_to_customer']);
    }

    public function test_admin_cannot_select_non_staff_recipient(): void
    {
        Http::fake([
            'api.iranpayamak.com/ws/v1/account/balance' => Http::response([
                'status' => 'success',
                'data' => ['credit' => 10],
            ], 200),
        ]);

        $admin = $this->staffUser(RoleName::CompanyAdmin);
        $nonStaff = User::factory()->create(['mobile' => '09125556677']);

        $this->actingAs($admin)
            ->from(route('admin.sms-settings.edit'))
            ->put(route('admin.sms-settings.update'), [
                'pattern_code' => 'OTP1',
                'otp_param' => 'code',
                'line_number' => '90008361',
                'operational_enabled' => '1',
                'request_created_send_to_managers' => '1',
                'request_created_manager_pattern_code' => 'MGR-PAT',
                'request_created_manager_user_ids' => [$nonStaff->id],
            ])
            ->assertRedirect(route('admin.sms-settings.edit'))
            ->assertSessionHasErrors('request_created_manager_user_ids.0');
    }
}
