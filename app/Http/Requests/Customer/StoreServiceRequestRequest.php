<?php

declare(strict_types=1);

namespace App\Http\Requests\Customer;

use App\Http\Requests\Operator\Concerns\ValidatesServiceRequestCustomFieldValues;
use App\Models\Customer;
use App\Models\CustomerAddress;
use App\Models\Device;
use App\Models\ServiceStatus;
use App\Models\ServiceType;
use App\Support\InitialServiceStatus;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Validator;

class StoreServiceRequestRequest extends FormRequest
{
    use ValidatesServiceRequestCustomFieldValues;

    public function authorize(): bool
    {
        return $this->user('customer') instanceof Customer;
    }

    /**
     * @return array<string, list<mixed>>
     */
    public function rules(): array
    {
        $customer = $this->user('customer');
        $customerId = $customer instanceof Customer ? $customer->id : 0;
        $hasAddress = $customer instanceof Customer
            && $customer->addresses()->exists();

        return [
            'device_id' => [
                'required',
                'integer',
                Rule::exists(Device::class, 'id')
                    ->where('customer_id', $customerId)
                    ->whereNull('deleted_at'),
            ],
            'service_type_id' => ['required', 'integer', Rule::exists(ServiceType::class, 'id')->whereNull('deleted_at')],
            'address_id' => [
                Rule::requiredIf($hasAddress && ! $this->boolean('create_address')),
                'nullable',
                'integer',
                Rule::exists(CustomerAddress::class, 'id')
                    ->where('customer_id', $customerId)
                    ->whereNull('deleted_at'),
            ],
            'create_address' => ['sometimes', 'boolean'],
            'priority' => ['nullable', 'string', 'max:20'],
            'problem_description' => ['required', 'string'],
            'preferred_date' => ['required', 'date'],
            'preferred_start_time' => ['required', 'date_format:H:i'],
            'preferred_end_time' => ['required', 'date_format:H:i'],
            'notes' => ['nullable', 'string'],
            'custom_field_values' => ['sometimes', 'array'],
            'custom_field_values.*' => ['nullable', 'string', 'max:255'],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'device_id.required' => 'دستگاه را انتخاب کنید.',
            'service_type_id.required' => 'نوع خدمت را انتخاب کنید.',
            'address_id.required' => 'نشانی را انتخاب کنید.',
            'problem_description.required' => 'شرح مشکل را بنویسید.',
            'preferred_date.required' => 'تاریخ ترجیحی را وارد کنید.',
            'preferred_start_time.required' => 'ساعت شروع را وارد کنید.',
            'preferred_end_time.required' => 'ساعت پایان را وارد کنید.',
        ];
    }

    public function withValidator(Validator $validator): void
    {
        $validator->after(function (Validator $validator): void {
            $this->validateDeviceServiceTypeLink($validator);
            $this->validateInitialStatus($validator);
            $this->validateMappedServiceRequestCustomFieldValues($validator);
        });
    }

    private function validateDeviceServiceTypeLink(Validator $validator): void
    {
        $deviceId = (int) $this->input('device_id');
        $serviceTypeId = (int) $this->input('service_type_id');
        if ($deviceId < 1 || $serviceTypeId < 1) {
            return;
        }

        $device = Device::query()->find($deviceId);
        if (! $device instanceof Device) {
            return;
        }

        $linked = ServiceType::query()
            ->whereKey($serviceTypeId)
            ->whereHas(
                'deviceTypes',
                fn ($query) => $query->where('device_types.id', $device->device_type_id),
            )
            ->exists();

        if (! $linked) {
            $validator->errors()->add(
                'service_type_id',
                'نوع خدمت با این دستگاه سازگار نیست.',
            );
        }
    }

    private function validateInitialStatus(Validator $validator): void
    {
        $serviceTypeId = (int) $this->input('service_type_id');
        if ($serviceTypeId < 1) {
            return;
        }

        $status = ServiceStatus::findByCode(InitialServiceStatus::CODE);

        if (! $status instanceof ServiceStatus) {
            $validator->errors()->add(
                'service_type_id',
                'وضعیت اولیه سامانه آماده نیست. با پشتیبانی تماس بگیرید.',
            );

            return;
        }

        $mapped = ServiceType::query()
            ->whereKey($serviceTypeId)
            ->whereHas(
                'statuses',
                fn ($query) => $query->where('service_statuses.id', $status->id),
            )
            ->exists();

        if (! $mapped) {
            $validator->errors()->add(
                'service_type_id',
                'این نوع خدمت هنوز برای ثبت درخواست آماده نیست.',
            );
        }
    }
}
