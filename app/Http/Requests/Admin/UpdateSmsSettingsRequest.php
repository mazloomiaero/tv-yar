<?php

declare(strict_types=1);

namespace App\Http\Requests\Admin;

use App\Support\RoleName;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class UpdateSmsSettingsRequest extends FormRequest
{
    public function authorize(): bool
    {
        $user = $this->user('web');

        return $user !== null && $user->hasRole(RoleName::CompanyAdmin);
    }

    /**
     * @return array<string, list<mixed>>
     */
    public function rules(): array
    {
        return [
            'api_key' => ['nullable', 'string', 'max:255'],
            'pattern_code' => ['nullable', 'string', 'max:100'],
            'otp_param' => ['nullable', 'string', 'max:50'],
            'line_number' => ['nullable', 'string', 'max:30'],
            'operational_enabled' => ['sometimes', 'boolean'],
            'request_created_send_to_customer' => ['sometimes', 'boolean'],
            'request_created_customer_pattern_code' => ['nullable', 'string', 'max:100'],
            'request_created_send_to_managers' => ['sometimes', 'boolean'],
            'request_created_manager_pattern_code' => ['nullable', 'string', 'max:100'],
            'request_created_manager_user_ids' => ['nullable', 'array'],
            'request_created_manager_user_ids.*' => [
                'integer',
                Rule::exists('users', 'id')->where(function ($query): void {
                    $query->whereIn('id', function ($subQuery): void {
                        $subQuery->select('user_id')
                            ->from('user_roles')
                            ->join('roles', 'roles.id', '=', 'user_roles.role_id')
                            ->whereIn('roles.name', RoleName::staffValues());
                    });
                }),
            ],
            'technician_assigned_send_to_technician' => ['sometimes', 'boolean'],
            'technician_assigned_pattern_code' => ['nullable', 'string', 'max:100'],
        ];
    }

    protected function prepareForValidation(): void
    {
        $this->merge([
            'operational_enabled' => $this->boolean('operational_enabled'),
            'request_created_send_to_customer' => $this->boolean('request_created_send_to_customer'),
            'request_created_send_to_managers' => $this->boolean('request_created_send_to_managers'),
            'request_created_manager_user_ids' => array_values(array_filter(
                (array) $this->input('request_created_manager_user_ids', []),
                static fn (mixed $id): bool => is_numeric($id) && (int) $id > 0,
            )),
            'technician_assigned_send_to_technician' => $this->boolean('technician_assigned_send_to_technician'),
        ]);
    }
}
