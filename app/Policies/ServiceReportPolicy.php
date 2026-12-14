<?php

declare(strict_types=1);

namespace App\Policies;

use App\Models\ServiceReport;
use App\Models\ServiceRequest;
use App\Models\User;
use App\Support\PermissionName;
use App\Support\RoleName;

final class ServiceReportPolicy
{
    public function viewAny(User $user): bool
    {
        return $user->hasPermission(PermissionName::ReportsView->value)
            && $user->hasRole(RoleName::CompanyAdmin);
    }

    public function view(User $user, ServiceReport $serviceReport): bool
    {
        if (! $user->hasPermission(PermissionName::ReportsView->value)) {
            return false;
        }

        return $user->hasRole(RoleName::CompanyAdmin)
            || $this->isAssignedTechnician($user, $serviceReport->serviceRequest);
    }

    public function create(User $user, ServiceRequest $serviceRequest): bool
    {
        return $user->hasPermission(PermissionName::ReportsCreate->value)
            && $this->isAssignedTechnician($user, $serviceRequest);
    }

    public function update(User $user, ServiceReport $serviceReport): bool
    {
        return $user->hasPermission(PermissionName::ReportsEdit->value)
            && $this->isAssignedTechnician($user, $serviceReport->serviceRequest);
    }

    private function isAssignedTechnician(User $user, ?ServiceRequest $serviceRequest): bool
    {
        if (! $serviceRequest instanceof ServiceRequest) {
            return false;
        }

        return $serviceRequest->isAssignedToUser($user);
    }
}
