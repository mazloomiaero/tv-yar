<?php

declare(strict_types=1);

use App\Support\ClosedServiceStatus;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * Align Closed display name with «اتمام خدمات», merge duplicate rows,
 * and enforce one feedback row per service request.
 * Fresh installs still rely on ServiceStatusSeeder for the closed row.
 */
return new class extends Migration
{
    public function up(): void
    {
        $closedId = $this->resolveClosedStatusId();

        if ($closedId !== null) {
            $this->mergeDuplicateCompletedStatuses($closedId);
        }

        $this->dedupeFeedbacks();

        Schema::table('feedbacks', function (Blueprint $table): void {
            $table->unique('service_request_id');
        });
    }

    public function down(): void
    {
        Schema::table('feedbacks', function (Blueprint $table): void {
            $table->dropUnique(['service_request_id']);
        });
    }

    private function resolveClosedStatusId(): ?int
    {
        $closed = DB::table('service_statuses')
            ->where('code', ClosedServiceStatus::CODE)
            ->orderBy('id')
            ->first();

        if ($closed !== null) {
            DB::table('service_statuses')
                ->where('id', $closed->id)
                ->update([
                    'name' => ClosedServiceStatus::NAME,
                    'is_system' => true,
                    'updated_at' => now(),
                ]);

            return (int) $closed->id;
        }

        $byName = DB::table('service_statuses')
            ->whereIn('name', [ClosedServiceStatus::NAME, 'بسته'])
            ->orderBy('id')
            ->first();

        if ($byName === null) {
            return null;
        }

        DB::table('service_statuses')
            ->where('id', $byName->id)
            ->update([
                'name' => ClosedServiceStatus::NAME,
                'code' => ClosedServiceStatus::CODE,
                'is_system' => true,
                'updated_at' => now(),
            ]);

        return (int) $byName->id;
    }

    private function mergeDuplicateCompletedStatuses(int $closedId): void
    {
        $duplicates = DB::table('service_statuses')
            ->where('id', '!=', $closedId)
            ->where(function ($query): void {
                $query->where('name', ClosedServiceStatus::NAME)
                    ->orWhere('name', 'بسته');
            })
            ->pluck('id')
            ->map(fn ($id): int => (int) $id)
            ->all();

        if ($duplicates === []) {
            return;
        }

        DB::table('service_requests')
            ->whereIn('status_id', $duplicates)
            ->update(['status_id' => $closedId]);

        DB::table('service_status_history')
            ->whereIn('service_status_id', $duplicates)
            ->update(['service_status_id' => $closedId]);

        foreach ($duplicates as $duplicateId) {
            $alreadyMapped = DB::table('service_type_statuses')
                ->where('service_status_id', $closedId)
                ->pluck('service_type_id')
                ->map(fn ($id): int => (int) $id)
                ->all();

            DB::table('service_type_statuses')
                ->where('service_status_id', $duplicateId)
                ->whereNotIn('service_type_id', $alreadyMapped)
                ->update(['service_status_id' => $closedId]);

            DB::table('service_type_statuses')
                ->where('service_status_id', $duplicateId)
                ->delete();
        }

        DB::table('service_statuses')->whereIn('id', $duplicates)->delete();
    }

    private function dedupeFeedbacks(): void
    {
        $duplicateRequestIds = DB::table('feedbacks')
            ->select('service_request_id')
            ->groupBy('service_request_id')
            ->havingRaw('COUNT(*) > 1')
            ->pluck('service_request_id');

        foreach ($duplicateRequestIds as $serviceRequestId) {
            $keepId = DB::table('feedbacks')
                ->where('service_request_id', $serviceRequestId)
                ->orderBy('id')
                ->value('id');

            if ($keepId === null) {
                continue;
            }

            DB::table('feedbacks')
                ->where('service_request_id', $serviceRequestId)
                ->where('id', '!=', $keepId)
                ->delete();
        }
    }
};
