<?php

declare(strict_types=1);

namespace App\Services\Sms;

use App\Models\ServiceRequest;
use App\Models\SmsMessage;
use App\Models\User;
use App\Support\FarazSmsCredentialsStore;
use App\Support\OperationalSmsSettingsStore;
use App\Support\RoleName;
use Illuminate\Support\Facades\Log;
use Throwable;

final class ServiceRequestCreatedSmsSender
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
                SmsMessage::PURPOSE_SERVICE_REQUEST_CREATED,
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
                SmsMessage::PURPOSE_SERVICE_REQUEST_CREATED,
                SmsMessage::STATUS_SKIPPED,
                null,
                null,
                'FarazSMS API key missing.',
                'service_request',
                $serviceRequestId,
            );

            Log::warning('Operational SMS skipped: FarazSMS API key missing.', [
                'service_request_id' => $serviceRequestId,
            ]);

            return;
        }

        $serviceRequest = ServiceRequest::query()
            ->with('customer')
            ->find($serviceRequestId);

        if (! $serviceRequest instanceof ServiceRequest) {
            $this->recorder->record(
                '',
                SmsMessage::PURPOSE_SERVICE_REQUEST_CREATED,
                SmsMessage::STATUS_SKIPPED,
                null,
                null,
                'Service request not found.',
                'service_request',
                $serviceRequestId,
            );

            return;
        }

        $event = $settings['request_created'];
        $attributes = $this->attributes($serviceRequest);
        $sentAudience = false;

        if ($event['send_to_customer']) {
            $sentAudience = true;
            $this->sendToCustomer($serviceRequest, $event['customer_pattern_code'], $attributes);
        }

        if ($event['send_to_managers']) {
            $sentAudience = true;
            $this->sendToManagers(
                $event['manager_user_ids'],
                $event['manager_pattern_code'],
                $attributes,
                (int) $serviceRequest->id,
            );
        }

        if (! $sentAudience) {
            $this->recorder->record(
                '',
                SmsMessage::PURPOSE_SERVICE_REQUEST_CREATED,
                SmsMessage::STATUS_SKIPPED,
                null,
                null,
                'Operational SMS is enabled but customer/manager send toggles are off.',
                'service_request',
                $serviceRequestId,
            );
        }
    }

    /**
     * @param  array<string, string>  $attributes
     */
    private function sendToCustomer(ServiceRequest $serviceRequest, string $patternCode, array $attributes): void
    {
        $mobile = trim((string) ($serviceRequest->customer?->mobile ?? ''));
        if ($mobile === '' || trim($patternCode) === '') {
            $this->recorder->record(
                $mobile,
                SmsMessage::PURPOSE_SERVICE_REQUEST_CREATED,
                SmsMessage::STATUS_SKIPPED,
                'customer',
                $patternCode !== '' ? $patternCode : null,
                $mobile === '' ? 'Customer mobile is empty.' : 'Customer pattern code is empty.',
                'service_request',
                (int) $serviceRequest->id,
            );

            return;
        }

        $this->safeSend($mobile, $patternCode, $attributes, [
            'audience' => 'customer',
            'related_type' => 'service_request',
            'related_id' => (int) $serviceRequest->id,
        ]);
    }

    /**
     * @param  list<int>  $userIds
     * @param  array<string, string>  $attributes
     */
    private function sendToManagers(array $userIds, string $patternCode, array $attributes, int $serviceRequestId): void
    {
        if ($userIds === [] || trim($patternCode) === '') {
            $this->recorder->record(
                '',
                SmsMessage::PURPOSE_SERVICE_REQUEST_CREATED,
                SmsMessage::STATUS_SKIPPED,
                'manager',
                $patternCode !== '' ? $patternCode : null,
                $userIds === [] ? 'No manager recipients selected.' : 'Manager pattern code is empty.',
                'service_request',
                $serviceRequestId,
            );

            return;
        }

        $users = User::query()
            ->whereIn('id', $userIds)
            ->whereHas('roles', fn ($query) => $query->whereIn('roles.name', RoleName::staffValues()))
            ->get(['id', 'mobile']);

        foreach ($users as $user) {
            $mobile = trim((string) ($user->mobile ?? ''));
            if ($mobile === '') {
                $this->recorder->record(
                    '',
                    SmsMessage::PURPOSE_SERVICE_REQUEST_CREATED,
                    SmsMessage::STATUS_SKIPPED,
                    'manager',
                    $patternCode,
                    'Manager mobile is empty.',
                    'service_request',
                    $serviceRequestId,
                    ['user_id' => (int) $user->id],
                );

                continue;
            }

            $this->safeSend($mobile, $patternCode, $attributes, [
                'audience' => 'manager',
                'related_type' => 'service_request',
                'related_id' => $serviceRequestId,
                'meta' => ['user_id' => (int) $user->id],
            ]);
        }
    }

    /**
     * Faraz pattern variables:
     * manager — «درخواست با number_req به نام full_name ثبت گردید.»
     * customer — «full_name عزیز درخواست شما ثبت شد...»
     *
     * @return array{full_name: string, number_req: string}
     */
    private function attributes(ServiceRequest $serviceRequest): array
    {
        $customer = $serviceRequest->customer;
        $name = trim(trim((string) ($customer?->first_name ?? '')).' '.trim((string) ($customer?->last_name ?? '')));

        return [
            'full_name' => $name !== '' ? $name : 'مشتری',
            'number_req' => (string) $serviceRequest->request_number,
        ];
    }

    /**
     * @param  array<string, string>  $attributes
     * @param  array{
     *     audience: string,
     *     related_type: string,
     *     related_id: int,
     *     meta?: array<string, mixed>
     * }  $context
     */
    private function safeSend(string $mobile, string $patternCode, array $attributes, array $context): void
    {
        try {
            $this->sms->sendPattern($mobile, $patternCode, $attributes, [
                'purpose' => SmsMessage::PURPOSE_SERVICE_REQUEST_CREATED,
                'audience' => $context['audience'],
                'related_type' => $context['related_type'],
                'related_id' => $context['related_id'],
                'meta' => $context['meta'] ?? [],
            ]);
        } catch (Throwable $exception) {
            Log::warning('Operational SMS send failed.', [
                'audience' => $context['audience'],
                'related_id' => $context['related_id'],
                'error' => $exception->getMessage(),
            ]);
        }
    }
}
