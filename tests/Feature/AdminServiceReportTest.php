<?php

declare(strict_types=1);

namespace Tests\Feature;

use App\Models\ServiceAssignment;
use App\Models\ServiceReport;
use App\Models\ServiceReportPart;
use App\Models\Technician;
use App\Support\AdminReportViewsStore;
use App\Support\RoleName;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class AdminServiceReportTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        $this->seedRbac();
        Storage::fake('local');
    }

    public function test_admin_index_groups_reports_by_service_request(): void
    {
        $admin = $this->staffUser(RoleName::CompanyAdmin);
        $first = ServiceReport::factory()->create([
            'description' => 'First report on the request.',
            'created_at' => now()->subDay(),
        ]);
        ServiceReport::factory()->create([
            'service_request_id' => $first->service_request_id,
            'description' => 'Second report on the same request.',
            'created_at' => now(),
        ]);

        $this->actingAs($admin)
            ->get(route('admin.service-reports.index'))
            ->assertOk()
            ->assertSee($first->serviceRequest?->request_number)
            ->assertSee('مشاهده گزارش‌ها')
            ->assertDontSee('First report on the request.');
    }

    public function test_admin_can_open_request_report_list_and_mark_report_viewed(): void
    {
        $admin = $this->staffUser(RoleName::CompanyAdmin);
        $report = ServiceReport::factory()->create([
            'description' => 'Compressor replaced and cooling verified.',
        ]);
        ServiceReportPart::query()->create([
            'service_report_id' => $report->id,
            'part_id' => null,
            'name' => 'Free gasket',
            'quantity' => '1.000',
            'unit_price' => '10.50',
            'total_price' => '10.50',
        ]);

        $this->actingAs($admin)
            ->get(route('admin.service-reports.by-request', $report->serviceRequest))
            ->assertOk()
            ->assertSee('جدید')
            ->assertSee('مشاهده');

        $this->actingAs($admin)
            ->get(route('admin.service-reports.show', $report))
            ->assertOk()
            ->assertSee('Compressor replaced and cooling verified.')
            ->assertSee('Free gasket');

        $this->assertTrue(app(AdminReportViewsStore::class)->hasViewed((int) $report->id));

        $this->actingAs($admin)
            ->get(route('admin.service-reports.by-request', $report->serviceRequest))
            ->assertOk()
            ->assertSee('دیده‌شده')
            ->assertDontSee('خوانده‌نشده');
    }

    public function test_technician_can_still_view_own_report(): void
    {
        $technicianUser = $this->staffUser(RoleName::Technician);
        $technician = Technician::factory()->create(['user_id' => $technicianUser->id]);
        $report = ServiceReport::factory()->create([
            'description' => 'Own technician report body.',
        ]);
        ServiceAssignment::factory()->create([
            'service_request_id' => $report->service_request_id,
            'technician_id' => $technician->id,
        ]);

        $this->actingAs($technicianUser)
            ->get(route('technician.reports.show', $report))
            ->assertOk()
            ->assertSee('Own technician report body.');
    }

    public function test_operator_cannot_open_admin_service_reports(): void
    {
        $operator = $this->staffUser(RoleName::Operator);
        $report = ServiceReport::factory()->create();

        $this->actingAs($operator)
            ->get(route('admin.service-reports.index'))
            ->assertForbidden();

        $this->actingAs($operator)
            ->get(route('admin.service-reports.by-request', $report->serviceRequest))
            ->assertForbidden();

        $this->actingAs($operator)
            ->get(route('admin.service-reports.show', $report))
            ->assertForbidden();
    }
}
