<?php

declare(strict_types=1);

namespace App\Jobs;

use App\Notifications\ServiceRequestCreatedNotification;
use App\Notifications\TechnicianAssignedNotification;
use App\Services\Sms\ServiceRequestCreatedSmsSender;
use App\Services\Sms\TechnicianAssignedSmsSender;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Queue\Queueable;
use Illuminate\Support\Facades\Log;

class SendSmsJob implements ShouldQueue
{
    use Queueable;

    public function __construct(
        public string $notificationName,
        public int $entityId,
    ) {}

    public function handle(
        ServiceRequestCreatedSmsSender $requestCreatedSms,
        TechnicianAssignedSmsSender $technicianAssignedSms,
    ): void {
        if ($this->notificationName === ServiceRequestCreatedNotification::NAME) {
            $requestCreatedSms->send($this->entityId);

            return;
        }

        if ($this->notificationName === TechnicianAssignedNotification::NAME) {
            $technicianAssignedSms->send($this->entityId);

            return;
        }

        Log::info('SMS stub (no vendor)', [
            'notification' => $this->notificationName,
            'entity_id' => $this->entityId,
        ]);
    }
}
