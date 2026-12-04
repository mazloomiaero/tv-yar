<?php

declare(strict_types=1);

namespace Tests\Feature;

use App\Events\ServiceRequestCreated;
use App\Models\Customer;
use App\Models\CustomerAddress;
use App\Models\Device;
use App\Models\DeviceType;
use App\Models\ServiceRequest;
use App\Models\ServiceStatus;
use App\Models\ServiceType;
use App\Support\InitialServiceStatus;
use App\Support\ServiceRequestSource;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Event;
use Tests\TestCase;

class CustomerServiceRequestTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        $this->seedRbac();
    }

    public function test_customer_can_create_service_request_for_own_device(): void
    {
        Event::fake([ServiceRequestCreated::class]);

        $context = $this->readyContext();

        $this->actingAs($context['customer'], 'customer')
            ->post(route('customer.service-requests.store'), $this->requestPayload($context))
            ->assertRedirect(route('customer.dashboard'));

        $serviceRequest = ServiceRequest::query()->first();
        $this->assertNotNull($serviceRequest);
        $this->assertSame($context['customer']->id, $serviceRequest->customer_id);
        $this->assertSame($context['device']->id, $serviceRequest->device_id);
        $this->assertSame(ServiceRequestSource::Website->value, $serviceRequest->source);
        $this->assertSame('normal', $serviceRequest->priority);
        $this->assertNull($serviceRequest->created_by);
        $this->assertSame($context['status']->id, $serviceRequest->status_id);

        $this->assertDatabaseHas('service_status_history', [
            'service_request_id' => $serviceRequest->id,
            'service_status_id' => $context['status']->id,
            'changed_by' => null,
        ]);

        Event::assertDispatched(
            ServiceRequestCreated::class,
            fn (ServiceRequestCreated $event): bool => $event->serviceRequestId === $serviceRequest->id,
        );
    }

    public function test_customer_cannot_use_another_customers_device(): void
    {
        $context = $this->readyContext();
        $other = Customer::factory()->create();
        $foreignDevice = Device::factory()->for($other)->create([
            'device_type_id' => $context['device']->device_type_id,
        ]);

        $this->actingAs($context['customer'], 'customer')
            ->from(route('customer.service-requests.create'))
            ->post(route('customer.service-requests.store'), $this->requestPayload($context, [
                'device_id' => $foreignDevice->id,
            ]))
            ->assertRedirect(route('customer.service-requests.create'))
            ->assertSessionHasErrors('device_id');

        $this->assertSame(0, ServiceRequest::query()->count());
    }

    public function test_guest_is_redirected_from_customer_create_form(): void
    {
        $this->get(route('customer.service-requests.create'))
            ->assertRedirect(route('customer.login'));
    }

    public function test_create_form_shows_empty_state_without_devices(): void
    {
        $customer = Customer::factory()->create();

        $this->actingAs($customer, 'customer')
            ->get(route('customer.service-requests.create'))
            ->assertOk()
            ->assertSee('هنوز دستگاهی برای حساب شما ثبت نشده است');
    }

    public function test_validation_failure_on_customer_store(): void
    {
        $customer = Customer::factory()->create();
        Device::factory()->for($customer)->create();

        $this->actingAs($customer, 'customer')
            ->from(route('customer.service-requests.create'))
            ->post(route('customer.service-requests.store'), [])
            ->assertRedirect(route('customer.service-requests.create'))
            ->assertSessionHasErrors([
                'device_id',
                'service_type_id',
                'problem_description',
                'preferred_date',
                'preferred_start_time',
                'preferred_end_time',
            ]);
    }

    /**
     * @return array{
     *     customer: Customer,
     *     device: Device,
     *     serviceType: ServiceType,
     *     address: CustomerAddress,
     *     status: ServiceStatus
     * }
     */
    private function readyContext(): array
    {
        $deviceType = DeviceType::factory()->create();
        $customer = Customer::factory()->create();
        $device = Device::factory()->for($customer)->create([
            'device_type_id' => $deviceType->id,
        ]);
        $status = ServiceStatus::factory()->create([
            'name' => InitialServiceStatus::NAME,
            'code' => InitialServiceStatus::CODE,
        ]);
        $serviceType = ServiceType::factory()->create(['name' => 'Repair']);
        $serviceType->deviceTypes()->sync([$deviceType->id]);
        $serviceType->statuses()->sync([$status->id]);
        $address = CustomerAddress::factory()->for($customer)->create();

        return [
            'customer' => $customer,
            'device' => $device,
            'serviceType' => $serviceType,
            'address' => $address,
            'status' => $status,
        ];
    }

    /**
     * @param  array<string, mixed>  $context
     * @param  array<string, mixed>  $overrides
     * @return array<string, mixed>
     */
    private function requestPayload(array $context, array $overrides = []): array
    {
        return array_merge([
            'device_id' => $context['device']->id,
            'service_type_id' => $context['serviceType']->id,
            'address_id' => $context['address']->id,
            'problem_description' => 'Screen flicker',
            'preferred_date' => '2026-09-12',
            'preferred_start_time' => '09:00',
            'preferred_end_time' => '12:00',
            'notes' => '',
        ], $overrides);
    }
}
