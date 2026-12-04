<?php

declare(strict_types=1);

namespace App\Services\Sms;

use App\Models\ServiceAssignment;
use App\Models\ServiceRequest;
use App\Models\SmsMessage;
use App\Support\FarazSmsCredentialsStore;
use App\Support\OperationalSmsSettingsStore;
use Illuminate\Support\Facades\Log;
use Throwable;

final class TechnicianAssignedSmsSender
{
    public function __construct(
        private OperationalSmsSettingsStore $settings,
        private FarazSmsCredentialsStore $credentials,
        private FarazSmsClient $sms,
        private SmsMessageRecorder $recorder,
    ) {}

    public function send(int $serviceRequestId): void
    {
        $settings = $this->settings->resolved();

        if (! $settings['enabled']) {
            $this->recorder->record(
                '',
                SmsMessage::PURPOSE_TECHNICIAN_ASSIGNED,
                SmsMessage::STATUS_SKIPPED,
                null,
                null,
                'Operational SMS is disabled.',
                'service_request',
                $serviceRequestId,
            );

            return;
        }

        if (! $this->credentials->hasApiKey()) {
            $this->recorder->record(
                '',
                SmsMessage::PURPOSE_TECHNICIAN_ASSIGNED,
                SmsMessage::STATUS_SKIPPED,
                null,
                null,
                'FarazSMS API key missing.',
                'service_request',
                $serviceRequestId,
            );

            Log::warning('Technician assignment SMS skipped: FarazSMS API key missing.', [
                'service_request_id' => $serviceRequestId,
            ]);

            return;
        }

        $event = $settings['technician_assigned'];
        if (! $event['send_to_technician']) {
            $this->recorder->record(
                '',
                SmsMessage::PURPOSE_TECHNICIAN_ASSIGNED,
                SmsMessage::STATUS_SKIPPED,
                'technician',
                null,
                'Technician assignment SMS toggle is off.',
                'service_request',
                $serviceRequestId,
            );

            return;
        }

        $patternCode = trim($event['pattern_code']);
        if ($patternCode === '') {
            $this->recorder->record(
                '',
                SmsMessage::PURPOSE_TECHNICIAN_ASSIGNED,
                SmsMessage::STATUS_SKIPPED,
                'technician',
                null,
                'Technician assignment pattern code is empty.',
                'service_request',
                $serviceRequestId,
            );

            return;
        }

        $serviceRequest = ServiceRequest::query()
            ->with('customer')
            ->find($serviceRequestId);

        if (! $serviceRequest instanceof ServiceRequest) {
            $this->recorder->record(
                '',
                SmsMessage::PURPOSE_TECHNICIAN_ASSIGNED,
                SmsMessage::STATUS_SKIPPED,
                null,
                $patternCode,
                'Service request not found.',
                'service_request',
                $serviceRequestId,
            );

            return;
        }

        $assignment = ServiceAssignment::query()
            ->with('technician.user')
            ->where('service_request_id', $serviceRequest->id)
            ->orderByDesc('id')
            ->first();

        if (! $assignment instanceof ServiceAssignment) {
            $this->recorder->record(
                '',
                SmsMessage::PURPOSE_TECHNICIAN_ASSIGNED,
                SmsMessage::STATUS_SKIPPED,
                'technician',
                $patternCode,
                'No assignment found for service request.',
                'service_request',
                $serviceRequestId,
            );

            return;
        }

        $mobile = $this->technicianMobile($assignment);

        if ($mobile === '') {
            $this->recorder->record(
                '',
                SmsMessage::PURPOSE_TECHNICIAN_ASSIGNED,
                SmsMessage::STATUS_SKIPPED,
                'technician',
                $patternCode,
                'Technician mobile is empty.',
                'service_request',
                $serviceRequestId,
                [
                    'technician_id' => (int) $assignment->technician_id,
                    'assignment_id' => (int) $assignment->id,
                ],
            );

            return;
        }

        $attributes = $this->attributes($serviceRequest);

        try {
            $this->sms->sendPattern($mobile, $patternCode, $attributes, [
                'purpose' => SmsMessage::PURPOSE_TECHNICIAN_ASSIGNED,
                'audience' => 'technician',
                'related_type' => 'service_request',
                'related_id' => (int) $serviceRequest->id,
                'meta' => [
                    'technician_id' => (int) $assignment->technician_id,
                    'assignment_id' => (int) $assignment->id,
                ],
            ]);
        } catch (Throwable $exception) {
            Log::warning('Technician assignment SMS send failed.', [
                'service_request_id' => $serviceRequestId,
                'assignment_id' => $assignment->id,
                'error' => $exception->getMessage(),
            ]);
        }
    }

    /**
     * Faraz pattern variables:
     * «یک ارجاع جدید به شماره num_req دارید. نام مشتری: name_mosh شماره همراه: tel_mosh»
     *
     * @return array{num_req: string, name_mosh: string, tel_mosh: string}
     */
    private function attributes(ServiceRequest $serviceRequest): array
    {
        $customer = $serviceRequest->customer;
        $name = trim(trim((string) ($customer?->first_name ?? '')).' '.trim((string) ($customer?->last_name ?? '')));

        return [
            'num_req' => (string) $serviceRequest->request_number,
            'name_mosh' => $name !== '' ? $name : 'مشتری',
            'tel_mosh' => trim((string) ($customer?->mobile ?? '')),
        ];
    }

    private function technicianMobile(ServiceAssignment $assignment): string
    {
        $user = $assignment->technician?->user;
        $mobile = trim((string) ($user?->mobile ?? ''));
        if ($mobile !== '') {
            return $mobile;
        }

        $username = trim((string) ($user?->username ?? ''));
        if (preg_match('/^09\d{9}$/', $username) === 1) {
            return $username;
        }

        return '';
    }
}
