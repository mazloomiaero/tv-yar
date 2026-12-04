<?php

declare(strict_types=1);

namespace Tests\Feature;

use App\Jobs\SendSmsJob;
use App\Models\Customer;
use App\Models\ServiceRequest;
use App\Models\SmsMessage;
use App\Notifications\ServiceRequestCreatedNotification;
use App\Services\Sms\ServiceRequestCreatedSmsSender;
use App\Support\FarazSmsCredentialsStore;
use App\Support\OperationalSmsSettingsStore;
use App\Support\RoleName;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class SmsMessageLogTest extends TestCase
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

    public function test_successful_operational_sms_is_logged(): void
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
            'request_created' => [
                'send_to_customer' => true,
                'customer_pattern_code' => 'CUST-PAT',
                'send_to_managers' => false,
                'manager_pattern_code' => '',
                'manager_user_ids' => [],
            ],
        ]);

        $customer = Customer::factory()->create(['mobile' => '09120001122']);
        $serviceRequest = ServiceRequest::factory()->create([
            'customer_id' => $customer->id,
            'request_number' => 'SR-1405-000010',
        ]);

        (new SendSmsJob(ServiceRequestCreatedNotification::NAME, (int) $serviceRequest->id))->handle(
            app(ServiceRequestCreatedSmsSender::class),
        );

        $this->assertDatabaseHas('sms_messages', [
            'recipient' => '09120001122',
            'purpose' => SmsMessage::PURPOSE_SERVICE_REQUEST_CREATED,
            'audience' => 'customer',
            'status' => SmsMessage::STATUS_SENT,
            'pattern_code' => 'CUST-PAT',
            'related_type' => 'service_request',
            'related_id' => $serviceRequest->id,
        ]);
    }

    public function test_failed_operational_sms_is_logged(): void
    {
        Http::fake([
            'api.iranpayamak.com/ws/v1/sms/pattern' => Http::response(['status' => 'error'], 422),
        ]);

        app(FarazSmsCredentialsStore::class)->update([
            'api_key' => 'faraz-key',
            'line_number' => '90008361',
        ]);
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

        $customer = Customer::factory()->create(['mobile' => '09120001122']);
        $serviceRequest = ServiceRequest::factory()->create(['customer_id' => $customer->id]);

        (new SendSmsJob(ServiceRequestCreatedNotification::NAME, (int) $serviceRequest->id))->handle(
            app(ServiceRequestCreatedSmsSender::class),
        );

        $this->assertDatabaseHas('sms_messages', [
            'recipient' => '09120001122',
            'status' => SmsMessage::STATUS_FAILED,
            'purpose' => SmsMessage::PURPOSE_SERVICE_REQUEST_CREATED,
        ]);
    }

    public function test_admin_can_view_sms_message_history(): void
    {
        $admin = $this->staffUser(RoleName::CompanyAdmin);

        SmsMessage::query()->create([
            'recipient' => '09121112233',
            'purpose' => SmsMessage::PURPOSE_SERVICE_REQUEST_CREATED,
            'audience' => 'customer',
            'pattern_code' => 'CUST',
            'status' => SmsMessage::STATUS_SENT,
            'error_message' => null,
            'related_type' => 'service_request',
            'related_id' => 12,
            'meta' => null,
        ]);

        $this->actingAs($admin)
            ->get(route('admin.sms-messages.index'))
            ->assertOk()
            ->assertSee('تاریخچه پیامک')
            ->assertSee('09121112233')
            ->assertSee('ارسال شد');
    }
}
