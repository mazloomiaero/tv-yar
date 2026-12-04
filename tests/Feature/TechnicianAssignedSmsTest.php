<?php

declare(strict_types=1);

namespace Tests\Feature;

use App\Jobs\SendSmsJob;
use App\Models\Customer;
use App\Models\ServiceAssignment;
use App\Models\ServiceRequest;
use App\Models\Technician;
use App\Notifications\TechnicianAssignedNotification;
use App\Support\FarazSmsCredentialsStore;
use App\Support\OperationalSmsSettingsStore;
use App\Support\RoleName;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class TechnicianAssignedSmsTest extends TestCase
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

    public function test_admin_can_save_technician_assigned_sms_settings(): void
    {
        Http::fake([
            'api.iranpayamak.com/ws/v1/account/balance' => Http::response([
                'status' => 'success',
                'data' => ['credit' => 10],
            ], 200),
        ]);

        $admin = $this->staffUser(RoleName::CompanyAdmin, ['mobile' => '09121110000']);

        $this->actingAs($admin)
            ->put(route('admin.sms-settings.update'), [
                'pattern_code' => 'OTP1',
                'otp_param' => 'code',
                'line_number' => '90008361',
                'operational_enabled' => '1',
                'technician_assigned_send_to_technician' => '1',
                'technician_assigned_pattern_code' => 'TECH-ASSIGN',
            ])
            ->assertRedirect(route('admin.sms-settings.edit'));

        $settings = app(OperationalSmsSettingsStore::class)->resolved();

        $this->assertTrue($settings['enabled']);
        $this->assertTrue($settings['technician_assigned']['send_to_technician']);
        $this->assertSame('TECH-ASSIGN', $settings['technician_assigned']['pattern_code']);
    }

    public function test_send_sms_job_sends_technician_pattern_on_assignment(): void
    {
        Http::fake([
            'api.iranpayamak.com/ws/v1/sms/pattern' => Http::response(['status' => 'success'], 201),
        ]);

        app(FarazSmsCredentialsStore::class)->update([
            'api_key' => 'faraz-key',
            'line_number' => '90008361',
        ]);

        app(OperationalSmsSettingsStore::class)->update([
            'enabled' => true,
            'technician_assigned' => [
                'send_to_technician' => true,
                'pattern_code' => 'TECH-ASSIGN',
            ],
        ]);

        $customer = Customer::factory()->create([
            'first_name' => 'حمید',
            'last_name' => 'محمدی',
            'mobile' => '09120001122',
        ]);
        $serviceRequest = ServiceRequest::factory()->create([
            'customer_id' => $customer->id,
            'request_number' => 'SR-1405-000099',
        ]);

        $techUser = $this->staffUser(RoleName::Technician, [
            'mobile' => '09123334455',
            'username' => '09123334455',
        ]);
        $technician = Technician::factory()->create(['user_id' => $techUser->id]);
        ServiceAssignment::factory()->create([
            'service_request_id' => $serviceRequest->id,
            'technician_id' => $technician->id,
        ]);

        app()->call([
            new SendSmsJob(TechnicianAssignedNotification::NAME, (int) $serviceRequest->id),
            'handle',
        ]);

        Http::assertSent(function ($request) use ($serviceRequest, $customer, $techUser): bool {
            $data = $request->data();

            return ($data['code'] ?? null) === 'TECH-ASSIGN'
                && ($data['recipient'] ?? null) === $techUser->mobile
                && ($data['attributes']['num_req'] ?? null) === $serviceRequest->request_number
                && ($data['attributes']['name_mosh'] ?? null) === 'حمید محمدی'
                && ($data['attributes']['tel_mosh'] ?? null) === $customer->mobile;
        });
    }

    public function test_send_sms_job_skips_when_technician_mobile_empty(): void
    {
        Http::fake();

        app(FarazSmsCredentialsStore::class)->update([
            'api_key' => 'faraz-key',
            'line_number' => '90008361',
        ]);
        app(OperationalSmsSettingsStore::class)->update([
            'enabled' => true,
            'technician_assigned' => [
                'send_to_technician' => true,
                'pattern_code' => 'TECH-ASSIGN',
            ],
        ]);

        $serviceRequest = ServiceRequest::factory()->create();
        $techUser = $this->staffUser(RoleName::Technician, [
            'mobile' => null,
            'username' => 'tech-no-mobile',
        ]);
        $technician = Technician::factory()->create(['user_id' => $techUser->id]);
        ServiceAssignment::factory()->create([
            'service_request_id' => $serviceRequest->id,
            'technician_id' => $technician->id,
        ]);

        app()->call([
            new SendSmsJob(TechnicianAssignedNotification::NAME, (int) $serviceRequest->id),
            'handle',
        ]);

        Http::assertNothingSent();
    }
}
