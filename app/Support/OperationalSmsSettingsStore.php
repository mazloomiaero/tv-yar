<?php

declare(strict_types=1);

namespace App\Support;

use Illuminate\Contracts\Encryption\DecryptException;
use Illuminate\Support\Facades\Crypt;
use Illuminate\Support\Facades\Storage;

/**
 * Operational (non-OTP) SMS toggles and pattern codes outside the 41-table schema.
 */
final class OperationalSmsSettingsStore
{
    public const PATH = 'operational_sms.json';

    /**
     * @return array{
     *     enabled: bool,
     *     request_created: array{
     *         send_to_customer: bool,
     *         customer_pattern_code: string,
     *         send_to_managers: bool,
     *         manager_pattern_code: string,
     *         manager_user_ids: list<int>
     *     },
     *     technician_assigned: array{
     *         send_to_technician: bool,
     *         pattern_code: string
     *     }
     * }
     */
    public function resolved(): array
    {
        return $this->readStored();
    }

    /**
     * @param  array{
     *     enabled?: bool|null,
     *     request_created?: array{
     *         send_to_customer?: bool|null,
     *         customer_pattern_code?: string|null,
     *         send_to_managers?: bool|null,
     *         manager_pattern_code?: string|null,
     *         manager_user_ids?: list<int|string>|null
     *     }|null,
     *     technician_assigned?: array{
     *         send_to_technician?: bool|null,
     *         pattern_code?: string|null
     *     }|null
     * }  $input
     */
    public function update(array $input): void
    {
        $current = $this->readStored();

        if (array_key_exists('enabled', $input)) {
            $current['enabled'] = (bool) $input['enabled'];
        }

        $event = $input['request_created'] ?? null;
        if (is_array($event)) {
            if (array_key_exists('send_to_customer', $event)) {
                $current['request_created']['send_to_customer'] = (bool) $event['send_to_customer'];
            }
            if (array_key_exists('customer_pattern_code', $event)) {
                $current['request_created']['customer_pattern_code'] = trim((string) ($event['customer_pattern_code'] ?? ''));
            }
            if (array_key_exists('send_to_managers', $event)) {
                $current['request_created']['send_to_managers'] = (bool) $event['send_to_managers'];
            }
            if (array_key_exists('manager_pattern_code', $event)) {
                $current['request_created']['manager_pattern_code'] = trim((string) ($event['manager_pattern_code'] ?? ''));
            }
            if (array_key_exists('manager_user_ids', $event)) {
                $ids = $event['manager_user_ids'] ?? [];
                $current['request_created']['manager_user_ids'] = is_array($ids)
                    ? array_values(array_unique(array_map(
                        static fn (mixed $id): int => (int) $id,
                        array_filter($ids, static fn (mixed $id): bool => is_numeric($id) && (int) $id > 0),
                    )))
                    : [];
            }
        }

        $assigned = $input['technician_assigned'] ?? null;
        if (is_array($assigned)) {
            if (array_key_exists('send_to_technician', $assigned)) {
                $current['technician_assigned']['send_to_technician'] = (bool) $assigned['send_to_technician'];
            }
            if (array_key_exists('pattern_code', $assigned)) {
                $current['technician_assigned']['pattern_code'] = trim((string) ($assigned['pattern_code'] ?? ''));
            }
        }

        $payload = json_encode($current, JSON_THROW_ON_ERROR);
        Storage::disk('local')->put(self::PATH, Crypt::encryptString($payload));
    }

    /**
     * @return array{
     *     enabled: bool,
     *     request_created: array{
     *         send_to_customer: bool,
     *         customer_pattern_code: string,
     *         send_to_managers: bool,
     *         manager_pattern_code: string,
     *         manager_user_ids: list<int>
     *     },
     *     technician_assigned: array{
     *         send_to_technician: bool,
     *         pattern_code: string
     *     }
     * }
     */
    private function readStored(): array
    {
        $defaults = $this->defaults();

        if (! Storage::disk('local')->exists(self::PATH)) {
            return $defaults;
        }

        try {
            $plain = Crypt::decryptString(Storage::disk('local')->get(self::PATH) ?? '');
            $decoded = json_decode($plain, true, 512, JSON_THROW_ON_ERROR);
        } catch (DecryptException|\JsonException|\TypeError) {
            return $defaults;
        }

        if (! is_array($decoded)) {
            return $defaults;
        }

        $event = is_array($decoded['request_created'] ?? null) ? $decoded['request_created'] : [];
        $ids = $event['manager_user_ids'] ?? [];
        $assigned = is_array($decoded['technician_assigned'] ?? null) ? $decoded['technician_assigned'] : [];

        return [
            'enabled' => (bool) ($decoded['enabled'] ?? false),
            'request_created' => [
                'send_to_customer' => (bool) ($event['send_to_customer'] ?? false),
                'customer_pattern_code' => trim((string) ($event['customer_pattern_code'] ?? '')),
                'send_to_managers' => (bool) ($event['send_to_managers'] ?? false),
                'manager_pattern_code' => trim((string) ($event['manager_pattern_code'] ?? '')),
                'manager_user_ids' => is_array($ids)
                    ? array_values(array_unique(array_map(
                        static fn (mixed $id): int => (int) $id,
                        array_filter($ids, static fn (mixed $id): bool => is_numeric($id) && (int) $id > 0),
                    )))
                    : [],
            ],
            'technician_assigned' => [
                'send_to_technician' => (bool) ($assigned['send_to_technician'] ?? false),
                'pattern_code' => trim((string) ($assigned['pattern_code'] ?? '')),
            ],
        ];
    }

    /**
     * @return array{
     *     enabled: bool,
     *     request_created: array{
     *         send_to_customer: bool,
     *         customer_pattern_code: string,
     *         send_to_managers: bool,
     *         manager_pattern_code: string,
     *         manager_user_ids: list<int>
     *     },
     *     technician_assigned: array{
     *         send_to_technician: bool,
     *         pattern_code: string
     *     }
     * }
     */
    private function defaults(): array
    {
        return [
            'enabled' => false,
            'request_created' => [
                'send_to_customer' => false,
                'customer_pattern_code' => '',
                'send_to_managers' => false,
                'manager_pattern_code' => '',
                'manager_user_ids' => [],
            ],
            'technician_assigned' => [
                'send_to_technician' => false,
                'pattern_code' => '',
            ],
        ];
    }
}
