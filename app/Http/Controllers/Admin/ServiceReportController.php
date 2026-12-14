<?php

declare(strict_types=1);

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\ServiceReport;
use App\Models\ServiceRequest;
use App\Models\ServiceStatus;
use App\Support\AdminReportViewsStore;
use Illuminate\Contracts\View\View;
use Illuminate\Foundation\Auth\Access\AuthorizesRequests;
use Illuminate\Http\Request;

class ServiceReportController extends Controller
{
    use AuthorizesRequests;

    public function index(Request $request, AdminReportViewsStore $views): View
    {
        $this->authorize('viewAny', ServiceReport::class);

        $q = trim((string) $request->query('q', ''));
        $statusId = (int) $request->query('status_id', 0);

        $serviceRequests = ServiceRequest::query()
            ->whereHas('reports')
            ->with(['customer', 'status'])
            ->withCount('reports')
            ->withMax('reports', 'created_at')
            ->when(
                $q !== '',
                fn ($query) => $query->where('request_number', 'like', '%'.$q.'%'),
            )
            ->when(
                $statusId > 0,
                fn ($query) => $query->where('status_id', $statusId),
            )
            ->orderByDesc('reports_max_created_at')
            ->paginate(30)
            ->withQueryString();

        $reportIdsByRequest = ServiceReport::query()
            ->whereIn('service_request_id', $serviceRequests->getCollection()->modelKeys())
            ->get(['id', 'service_request_id'])
            ->groupBy('service_request_id');

        $viewed = $views->viewedMap();
        $newCounts = [];
        foreach ($reportIdsByRequest as $requestId => $rows) {
            $newCounts[(int) $requestId] = $rows
                ->filter(fn (ServiceReport $report): bool => ! isset($viewed[$report->id]))
                ->count();
        }

        return view('admin.service-reports.index', [
            'title' => 'گزارش‌های خدمت',
            'serviceRequests' => $serviceRequests,
            'newCounts' => $newCounts,
            'q' => $q,
            'statusId' => $statusId > 0 ? $statusId : null,
            'statuses' => ServiceStatus::query()->orderBy('name')->get(),
        ]);
    }

    public function byRequest(ServiceRequest $serviceRequest, AdminReportViewsStore $views): View
    {
        $this->authorize('viewAny', ServiceReport::class);

        $serviceRequest->load(['customer', 'status']);
        $reports = $serviceRequest->reports()
            ->orderByDesc('id')
            ->get();

        return view('admin.service-reports.by-request', [
            'title' => 'گزارش‌های '.$serviceRequest->request_number,
            'serviceRequest' => $serviceRequest,
            'reports' => $reports,
            'viewed' => $views->viewedMap(),
        ]);
    }

    public function show(ServiceReport $report, AdminReportViewsStore $views): View
    {
        $this->authorize('view', $report);

        $views->markViewed((int) $report->id);

        $report->load([
            'parts',
            'images',
            'serviceRequest.customer',
            'serviceRequest.status',
        ]);

        return view('admin.service-reports.show', [
            'title' => 'گزارش خدمت #'.$report->id,
            'report' => $report,
        ]);
    }
}
