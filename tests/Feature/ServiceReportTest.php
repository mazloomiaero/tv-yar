<?php

declare(strict_types=1);

namespace Tests\Feature;

use App\Events\ServiceReportCreated;
use App\Events\ServiceStatusChanged;
use App\Models\Customer;
use App\Models\CustomerAddress;
use App\Models\Device;
use App\Models\DeviceType;
use App\Models\Part;
use App\Models\Permission;
use App\Models\Role;
use App\Models\ServiceAssignment;
use App\Models\ServiceReport;
use App\Models\ServiceRequest;
use App\Models\ServiceStatus;
use App\Models\ServiceType;
use App\Models\Technician;
use App\Models\User;
use App\Support\InitialServiceStatus;
use App\Support\PermissionName;
use App\Support\RoleName;
use Illuminate\Database\Eloquent\SoftDeletes;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Event;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class ServiceReportTest extends TestCase
{
    use RefreshDatabase;

    private const VALID_DESCRIPTION = 'Replaced the compressor and verified cooling.';

    protected function setUp(): void
    {
        parent::setUp();

        $this->seedRbac();
    }

    public function test_assigned_technician_can_create_a_report_with_catalog_and_free_parts_and_images(): void
    {
        Event::fake([ServiceReportCreated::class, ServiceStatusChanged::class]);
        Storage::fake('public');

        $user = $this->staffUser(RoleName::Technician);
        $context = $this->assignedContext($user);
        $catalog = Part::factory()->create([
            'name' => 'Compressor',
            'default_unit_price' => '2000.00',
        ]);

        $before = $this->pngUpload('before.png');
        $after = $this->pngUpload('after.png');

        $response = $this->actingAs($user)
            ->post(route('technician.reports.store', $context['assignment']), [
                'description' => self::VALID_DESCRIPTION,
                'status_id' => $context['nextStatus']->id,
                'parts' => [
                    [
                        'part_id' => $catalog->id,
                        'name' => 'Client override name',
                        'quantity' => '2.5',
                        'unit_price' => '2100.00',
                        'total_price' => '1.00',
                    ],
                    [
                        'part_id' => $catalog->id,
                        'quantity' => '1',
                    ],
                    [
                        'name' => 'Free gasket',
                        'quantity' => '3',
                        'unit_price' => '10.50',
                        'total_price' => '999.00',
                    ],
                ],
                'images' => [
                    'before' => [$before],
                    'after' => [$after],
                ],
            ]);

        $report = ServiceReport::query()->first();
        $this->assertNotNull($report);
        $response->assertRedirect(route('technician.reports.show', $report));

        $this->assertSame($context['request']->id, $report->service_request_id);
        $this->assertSame(self::VALID_DESCRIPTION, $report->description);
        $this->assertSame(3, $report->parts()->count());

        $catalogEdited = $report->parts()->where('quantity', '2.500')->first();
        $this->assertNotNull($catalogEdited);
        $this->assertSame($catalog->id, $catalogEdited->part_id);
        $this->assertSame('Compressor', $catalogEdited->name);
        $this->assertSame('2000.00', (string) $catalogEdited->unit_price);
        $this->assertSame('5000.00', (string) $catalogEdited->total_price);

        $catalogDefault = $report->parts()->where('quantity', '1.000')->first();
        $this->assertNotNull($catalogDefault);
        $this->assertSame('2000.00', (string) $catalogDefault->total_price);

        $free = $report->parts()->whereNull('part_id')->first();
        $this->assertNotNull($free);
        $this->assertSame('Free gasket', $free->name);
        $this->assertSame('31.50', (string) $free->total_price);

        $this->assertSame(2, $report->images()->count());
        $beforeImage = $report->images()->where('kind', 'before')->first();
        $this->assertNotNull($beforeImage);
        $this->assertStringStartsWith('service-reports/before/', $beforeImage->path);
        Storage::disk('public')->assertExists($beforeImage->path);

        $afterImage = $report->images()->where('kind', 'after')->first();
        $this->assertNotNull($afterImage);
        $this->assertStringStartsWith('service-reports/after/', $afterImage->path);

        $context['request']->refresh();
        $this->assertSame($context['nextStatus']->id, $context['request']->status_id);
        $this->assertDatabaseHas('service_status_history', [
            'service_request_id' => $context['request']->id,
            'service_status_id' => $context['nextStatus']->id,
            'changed_by' => $user->id,
        ]);

        Event::assertDispatched(
            ServiceReportCreated::class,
            fn (ServiceReportCreated $event): bool => $event->serviceReportId === $report->id,
        );
        Event::assertDispatched(
            ServiceStatusChanged::class,
            fn (ServiceStatusChanged $event): bool => $event->serviceRequestId === $context['request']->id,
        );

        $this->actingAs($user)
            ->get(route('technician.reports.show', $report))
            ->assertOk()
            ->assertSee(self::VALID_DESCRIPTION)
            ->assertSee('شرح گزارش')
            ->assertSee('Compressor')
            ->assertSee('Free gasket');
    }

    public function test_unassigned_technician_cannot_create_a_report(): void
    {
        $user = $this->staffUser(RoleName::Technician);
        Technician::factory()->create(['user_id' => $user->id]);
        $other = Technician::factory()->create();
        $assignment = ServiceAssignment::factory()->create(['technician_id' => $other->id]);

        $this->actingAs($user)
            ->post(route('technician.reports.store', $assignment), [
                'parts' => [
                    [
                        'name' => 'Free gasket',
                        'quantity' => '1',
                        'unit_price' => '10.00',
                    ],
                ],
            ])
            ->assertNotFound();

        $this->assertSame(0, ServiceReport::query()->count());
    }

    public function test_technician_without_report_permission_is_forbidden(): void
    {
        $user = $this->staffUser(RoleName::Technician);
        $role = Role::query()->where('name', RoleName::Technician->value)->firstOrFail();
        $role->permissions()->detach(
            Permission::query()->where('name', PermissionName::ReportsCreate->value)->pluck('id')
        );
        $context = $this->assignedContext($user);

        $this->actingAs($user)
            ->post(route('technician.reports.store', $context['assignment']), [
                'parts' => [
                    [
                        'name' => 'Free gasket',
                        'quantity' => '1',
                        'unit_price' => '10.00',
                    ],
                ],
            ])
            ->assertForbidden();
    }

    public function test_tampered_catalog_unit_price_is_replaced_with_the_catalog_price(): void
    {
        $user = $this->staffUser(RoleName::Technician);
        $context = $this->assignedContext($user);
        $catalog = Part::factory()->create([
            'name' => 'Fan motor',
            'default_unit_price' => '1500.50',
        ]);

        $this->actingAs($user)
            ->get(route('technician.reports.create', $context['assignment']))
            ->assertOk()
            ->assertSee('data-price="1500.50"', false)
            ->assertSee('name="description"', false)
            ->assertSee('name="status_id"', false)
            ->assertSee('وضعیت بعدی')
            ->assertSee($context['nextStatus']->name);

        $this->actingAs($user)
            ->post(route('technician.reports.store', $context['assignment']), [
                'description' => self::VALID_DESCRIPTION,
                'status_id' => $context['nextStatus']->id,
                'parts' => [
                    [
                        'part_id' => $catalog->id,
                        'quantity' => '2',
                        'unit_price' => '1.00',
                    ],
                ],
            ])
            ->assertRedirect();

        $line = ServiceReport::query()->firstOrFail()->parts()->first();
        $this->assertNotNull($line);
        $this->assertSame('1500.50', (string) $line->unit_price);
        $this->assertSame('3001.00', (string) $line->total_price);
        $this->assertNotSame('1.00', (string) $line->unit_price);
    }

    public function test_missing_or_empty_description_is_rejected(): void
    {
        $user = $this->staffUser(RoleName::Technician);
        $context = $this->assignedContext($user);
        $createUrl = route('technician.reports.create', $context['assignment']);
        $storeUrl = route('technician.reports.store', $context['assignment']);
        $parts = [
            'status_id' => $context['nextStatus']->id,
            'parts' => [
                [
                    'name' => 'Free gasket',
                    'quantity' => '1',
                    'unit_price' => '10.00',
                ],
            ],
        ];

        $this->actingAs($user)
            ->from($createUrl)
            ->post($storeUrl, $parts)
            ->assertRedirect($createUrl)
            ->assertSessionHasErrors('description');

        $this->actingAs($user)
            ->from($createUrl)
            ->post($storeUrl, $parts + ['description' => '   '])
            ->assertRedirect($createUrl)
            ->assertSessionHasErrors('description');

        $this->actingAs($user)
            ->from($createUrl)
            ->post($storeUrl, $parts + ['description' => 'too short'])
            ->assertRedirect($createUrl)
            ->assertSessionHasErrors('description');

        $this->assertSame(0, ServiceReport::query()->count());
    }

    public function test_valid_description_is_stored_on_the_report(): void
    {
        $user = $this->staffUser(RoleName::Technician);
        $context = $this->assignedContext($user);
        $description = 'Sealed the drain line and confirmed there is no leak.';

        $this->actingAs($user)
            ->post(route('technician.reports.store', $context['assignment']), [
                'description' => $description,
                'status_id' => $context['nextStatus']->id,
                'parts' => [
                    [
                        'name' => 'Free gasket',
                        'quantity' => '1',
                        'unit_price' => '10.00',
                    ],
                ],
            ])
            ->assertRedirect();

        $report = ServiceReport::query()->first();
        $this->assertNotNull($report);
        $this->assertSame($description, $report->description);
    }

    public function test_free_text_part_requires_name_and_price(): void
    {
        $user = $this->staffUser(RoleName::Technician);
        $context = $this->assignedContext($user);

        $this->actingAs($user)
            ->from(route('technician.reports.create', $context['assignment']))
            ->post(route('technician.reports.store', $context['assignment']), [
                'description' => self::VALID_DESCRIPTION,
                'status_id' => $context['nextStatus']->id,
                'parts' => [
                    [
                        'quantity' => '1',
                    ],
                ],
            ])
            ->assertRedirect(route('technician.reports.create', $context['assignment']))
            ->assertSessionHasErrors(['parts.0.name', 'parts.0.unit_price']);
    }

    public function test_status_outside_service_type_mapping_is_rejected(): void
    {
        $user = $this->staffUser(RoleName::Technician);
        $context = $this->assignedContext($user);
        $unmapped = ServiceStatus::factory()->create(['name' => 'Unmapped status']);
        $createUrl = route('technician.reports.create', $context['assignment']);

        $this->actingAs($user)
            ->from($createUrl)
            ->post(route('technician.reports.store', $context['assignment']), [
                'description' => self::VALID_DESCRIPTION,
                'status_id' => $unmapped->id,
                'parts' => [
                    [
                        'name' => 'Free gasket',
                        'quantity' => '1',
                        'unit_price' => '10.00',
                    ],
                ],
            ])
            ->assertRedirect($createUrl)
            ->assertSessionHasErrors('status_id');

        $this->assertSame(0, ServiceReport::query()->count());
        $context['request']->refresh();
        $this->assertSame($context['initialStatus']->id, $context['request']->status_id);
    }

    public function test_missing_status_id_is_rejected(): void
    {
        $user = $this->staffUser(RoleName::Technician);
        $context = $this->assignedContext($user);
        $createUrl = route('technician.reports.create', $context['assignment']);

        $this->actingAs($user)
            ->from($createUrl)
            ->post(route('technician.reports.store', $context['assignment']), [
                'description' => self::VALID_DESCRIPTION,
                'parts' => [
                    [
                        'name' => 'Free gasket',
                        'quantity' => '1',
                        'unit_price' => '10.00',
                    ],
                ],
            ])
            ->assertRedirect($createUrl)
            ->assertSessionHasErrors('status_id');

        $this->assertSame(0, ServiceReport::query()->count());
    }

    public function test_reports_are_not_soft_deleted_entities(): void
    {
        $report = ServiceReport::factory()->create();

        $this->assertDatabaseHas('service_reports', ['id' => $report->id]);
        $this->assertNotContains(
            SoftDeletes::class,
            class_uses_recursive(ServiceReport::class),
        );
    }

    /**
     * @return array{
     *     assignment: ServiceAssignment,
     *     request: ServiceRequest,
     *     initialStatus: ServiceStatus,
     *     nextStatus: ServiceStatus
     * }
     */
    private function assignedContext(User $user): array
    {
        $deviceType = DeviceType::factory()->create(['name' => 'TV']);
        $customer = Customer::factory()->create();
        $device = Device::factory()->for($customer)->create([
            'device_type_id' => $deviceType->id,
        ]);
        $initialStatus = ServiceStatus::factory()->create(['name' => InitialServiceStatus::NAME]);
        $nextStatus = ServiceStatus::factory()->create(['name' => 'تعمیر شد']);
        $serviceType = ServiceType::factory()->create(['name' => 'Repair']);
        $serviceType->deviceTypes()->sync([$deviceType->id]);
        $serviceType->statuses()->sync([$initialStatus->id, $nextStatus->id]);
        $address = CustomerAddress::factory()->for($customer)->create();
        $request = ServiceRequest::factory()->create([
            'customer_id' => $customer->id,
            'device_id' => $device->id,
            'service_type_id' => $serviceType->id,
            'address_id' => $address->id,
            'status_id' => $initialStatus->id,
        ]);
        $technician = Technician::factory()->create(['user_id' => $user->id]);
        $assignment = ServiceAssignment::factory()->create([
            'service_request_id' => $request->id,
            'technician_id' => $technician->id,
        ]);

        return [
            'assignment' => $assignment,
            'request' => $request,
            'initialStatus' => $initialStatus,
            'nextStatus' => $nextStatus,
        ];
    }

    private function pngUpload(string $name): UploadedFile
    {
        $png = base64_decode('iVBORw0KGgoAAAANSUhEUgAAAAEAAAABCAQAAAC1HAwCAAAAC0lEQVR42mP8/x8AAwMCAO+ip1sAAAAASUVORK5CYII=');

        return UploadedFile::fake()->createWithContent($name, is_string($png) ? $png : '');
    }
}
