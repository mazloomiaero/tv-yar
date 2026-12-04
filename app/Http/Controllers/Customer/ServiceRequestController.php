<?php

declare(strict_types=1);

namespace App\Http\Controllers\Customer;

use App\Actions\ServiceRequest\CreateServiceRequest;
use App\Http\Controllers\Controller;
use App\Http\Requests\Customer\StoreServiceRequestRequest;
use App\Models\Customer;
use App\Models\DeviceType;
use App\Models\User;
use App\Services\CustomField\CustomFieldService;
use App\Support\ServiceRequestSource;
use Illuminate\Contracts\View\View;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;

class ServiceRequestController extends Controller
{
    public function create(Request $request, CustomFieldService $customFields): View
    {
        $customer = $this->authenticatedCustomer($request);
        $customer->load(['devices.deviceType', 'addresses']);

        $deviceTypeIds = $customer->devices->pluck('device_type_id')->unique()->filter()->all();
        $serviceTypesByDeviceType = DeviceType::query()
            ->whereIn('id', $deviceTypeIds)
            ->with(['serviceTypes' => fn ($query) => $query->orderBy('name')])
            ->get()
            ->mapWithKeys(
                fn (DeviceType $deviceType) => [$deviceType->id => $deviceType->serviceTypes],
            );

        return view('customer.service-requests.create', [
            'title' => 'ثبت درخواست خدمت',
            'customer' => $customer,
            'devices' => $customer->devices,
            'addresses' => $customer->addresses,
            'serviceTypesByDeviceType' => $serviceTypesByDeviceType,
            'customFieldsByServiceType' => $customFields->fieldsGroupedByServiceType(),
        ]);
    }

    public function store(
        StoreServiceRequestRequest $request,
        CreateServiceRequest $createServiceRequest,
    ): RedirectResponse {
        $customer = $this->authenticatedCustomer($request);
        $validated = $request->validated();
        $actor = $customer->user;
        if (! $actor instanceof User) {
            $actor = null;
        }

        $createServiceRequest->execute(
            $customer,
            $actor,
            $this->createAttributes($validated, $customer),
            $this->customFieldValues($validated),
            (int) config('document.year'),
        );

        return redirect()
            ->route('customer.dashboard')
            ->with('status', 'درخواست خدمت ثبت شد.');
    }

    private function authenticatedCustomer(Request $request): Customer
    {
        $customer = $request->user('customer');
        if (! $customer instanceof Customer) {
            abort(403);
        }

        return $customer;
    }

    /**
     * @param  array<string, mixed>  $validated
     * @return array{
     *     device_id: int,
     *     service_type_id: int,
     *     address_id?: int|null,
     *     create_address?: bool,
     *     source: string,
     *     priority: string,
     *     problem_description: string,
     *     preferred_date: string,
     *     preferred_start_time: string,
     *     preferred_end_time: string,
     *     notes: string
     * }
     */
    private function createAttributes(array $validated, Customer $customer): array
    {
        $hasAddress = $customer->addresses()->exists();
        $createAddress = ! empty($validated['create_address']) || ! $hasAddress;

        return [
            'device_id' => (int) $validated['device_id'],
            'service_type_id' => (int) $validated['service_type_id'],
            'address_id' => $createAddress ? null : (int) ($validated['address_id'] ?? 0),
            'create_address' => $createAddress,
            'source' => ServiceRequestSource::Website->value,
            'priority' => (string) ($validated['priority'] ?? 'normal'),
            'problem_description' => (string) $validated['problem_description'],
            'preferred_date' => (string) $validated['preferred_date'],
            'preferred_start_time' => (string) $validated['preferred_start_time'],
            'preferred_end_time' => (string) $validated['preferred_end_time'],
            'notes' => (string) ($validated['notes'] ?? ''),
        ];
    }

    /**
     * @param  array<string, mixed>  $validated
     * @return array<int, string>
     */
    private function customFieldValues(array $validated): array
    {
        $raw = $validated['custom_field_values'] ?? [];
        if (! is_array($raw)) {
            return [];
        }

        $values = [];
        foreach ($raw as $fieldId => $value) {
            if ($value === null || $value === '') {
                continue;
            }
            $values[(int) $fieldId] = (string) $value;
        }

        return $values;
    }
}
