<?php

declare(strict_types=1);

namespace App\Http\Controllers\Technician;

use App\Actions\ServiceReport\CreateServiceReport;
use App\Http\Controllers\Controller;
use App\Http\Requests\Technician\StoreServiceReportRequest;
use App\Models\Part;
use App\Models\ServiceAssignment;
use App\Models\ServiceReport;
use App\Models\Technician;
use App\Models\User;
use App\Support\ServiceReportImageKind;
use Illuminate\Contracts\View\View;
use Illuminate\Foundation\Auth\Access\AuthorizesRequests;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;

class ServiceReportController extends Controller
{
    use AuthorizesRequests;

    public function create(Request $request, ServiceAssignment $assignment): View
    {
        $this->assertOwnAssignment($request, $assignment);
        $serviceRequest = $assignment->serviceRequest;
        $this->authorize('create', [ServiceReport::class, $serviceRequest]);

        $serviceRequest?->loadMissing(['status', 'serviceType.statuses']);

        return view('technician.reports.create', [
            'title' => 'ثبت گزارش خدمت',
            'assignment' => $assignment,
            'serviceRequest' => $serviceRequest,
            'parts' => Part::query()->orderBy('name')->get(),
            'imageKinds' => ServiceReportImageKind::cases(),
            'allowedStatuses' => $serviceRequest?->serviceType?->statuses ?? collect(),
        ]);
    }

    public function store(
        StoreServiceReportRequest $request,
        ServiceAssignment $assignment,
        CreateServiceReport $createServiceReport,
    ): RedirectResponse {
        $this->assertOwnAssignment($request, $assignment);

        $user = $request->user('web');
        if (! $user instanceof User) {
            abort(403);
        }

        $report = $createServiceReport->execute(
            $assignment->serviceRequest,
            $request->partLines(),
            $request->imagesByKind(),
            $request->reportDescription(),
            $request->selectedStatus(),
            $user,
        );

        return redirect()
            ->route('technician.reports.show', $report)
            ->with('status', 'گزارش خدمت ثبت شد.');
    }

    public function show(Request $request, ServiceReport $report): View
    {
        $this->authorize('view', $report);

        $report->load([
            'parts',
            'images',
            'serviceRequest.customer',
            'serviceRequest.status',
        ]);

        return view('technician.reports.show', [
            'title' => 'گزارش خدمت',
            'report' => $report,
        ]);
    }

    private function assertOwnAssignment(Request $request, ServiceAssignment $assignment): void
    {
        $user = $request->user('web');
        $technician = Technician::forUser($user instanceof User ? $user : null);

        if (! $technician instanceof Technician || $assignment->technician_id !== $technician->id) {
            abort(404);
        }

        $assignment->loadMissing('serviceRequest');
    }
}
