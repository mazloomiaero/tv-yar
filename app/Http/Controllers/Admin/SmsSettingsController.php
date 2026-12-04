<?php

declare(strict_types=1);

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\UpdateSmsSettingsRequest;
use App\Models\User;
use App\Services\Sms\FarazSmsClient;
use App\Support\FarazSmsCredentialsStore;
use App\Support\OperationalSmsSettingsStore;
use App\Support\RoleName;
use Illuminate\Contracts\View\View;
use Illuminate\Http\RedirectResponse;

class SmsSettingsController extends Controller
{
    public function edit(
        FarazSmsCredentialsStore $store,
        OperationalSmsSettingsStore $operational,
        FarazSmsClient $sms,
    ): View {
        $resolved = $store->resolved();
        $apiKey = $resolved['api_key'];
        $operationalSettings = $operational->resolved();

        return view('admin.sms-settings.edit', [
            'title' => 'SMS settings',
            'patternCode' => $resolved['pattern_code'],
            'otpParam' => $resolved['otp_param'],
            'lineNumber' => $resolved['line_number'],
            'apiKeyConfigured' => $apiKey !== '',
            'apiKeyHint' => $apiKey !== '' ? $this->maskApiKey($apiKey) : null,
            'smsCredit' => $sms->credit(),
            'operationalEnabled' => $operationalSettings['enabled'],
            'requestCreated' => $operationalSettings['request_created'],
            'technicianAssigned' => $operationalSettings['technician_assigned'],
            'staffUsers' => User::query()
                ->whereHas('roles', fn ($query) => $query->whereIn('roles.name', RoleName::staffValues()))
                ->with('roles')
                ->orderBy('username')
                ->get(['id', 'username', 'first_name', 'last_name', 'mobile', 'name']),
        ]);
    }

    public function update(
        UpdateSmsSettingsRequest $request,
        FarazSmsCredentialsStore $store,
        OperationalSmsSettingsStore $operational,
    ): RedirectResponse {
        $validated = $request->validated();

        $store->update([
            'api_key' => $validated['api_key'] ?? null,
            'pattern_code' => $validated['pattern_code'] ?? null,
            'otp_param' => $validated['otp_param'] ?? null,
            'line_number' => $validated['line_number'] ?? null,
        ]);

        $managerUserIds = array_values(array_unique(array_map(
            static fn (mixed $id): int => (int) $id,
            $validated['request_created_manager_user_ids'] ?? [],
        )));
        $customerPattern = trim((string) ($validated['request_created_customer_pattern_code'] ?? ''));
        $managerPattern = trim((string) ($validated['request_created_manager_pattern_code'] ?? ''));
        // Pattern / recipients imply intent; separate toggles were easy to leave off after other saves.
        $sendToCustomer = (bool) ($validated['request_created_send_to_customer'] ?? false)
            || $customerPattern !== '';
        $sendToManagers = (bool) ($validated['request_created_send_to_managers'] ?? false)
            || ($managerUserIds !== [] && $managerPattern !== '');

        $technicianPattern = trim((string) ($validated['technician_assigned_pattern_code'] ?? ''));
        $sendToTechnician = (bool) ($validated['technician_assigned_send_to_technician'] ?? false)
            || $technicianPattern !== '';

        $operational->update([
            'enabled' => (bool) ($validated['operational_enabled'] ?? false),
            'request_created' => [
                'send_to_customer' => $sendToCustomer,
                'customer_pattern_code' => $customerPattern,
                'send_to_managers' => $sendToManagers,
                'manager_pattern_code' => $managerPattern,
                'manager_user_ids' => $managerUserIds,
            ],
            'technician_assigned' => [
                'send_to_technician' => $sendToTechnician,
                'pattern_code' => $technicianPattern,
            ],
        ]);

        return redirect()
            ->route('admin.sms-settings.edit')
            ->with('status', 'تنظیمات پیامک ذخیره شد.');
    }

    private function maskApiKey(string $apiKey): string
    {
        $length = strlen($apiKey);

        if ($length <= 8) {
            return str_repeat('•', $length);
        }

        return str_repeat('•', max(0, $length - 4)).substr($apiKey, -4);
    }
}
