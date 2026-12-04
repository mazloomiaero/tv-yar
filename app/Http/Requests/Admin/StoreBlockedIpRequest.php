<?php

declare(strict_types=1);

namespace App\Http\Requests\Admin;

use App\Support\RoleName;
use Illuminate\Foundation\Http\FormRequest;

class StoreBlockedIpRequest extends FormRequest
{
    public function authorize(): bool
    {
        $user = $this->user('web');

        return $user !== null && $user->hasRole(RoleName::CompanyAdmin);
    }

    /**
     * @return array<string, list<string>>
     */
    public function rules(): array
    {
        return [
            'ip' => ['required', 'ip'],
            'reason' => ['nullable', 'string', 'max:255'],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'ip.required' => 'آی‌پی را وارد کنید.',
            'ip.ip' => 'آی‌پی معتبر نیست.',
        ];
    }
}
