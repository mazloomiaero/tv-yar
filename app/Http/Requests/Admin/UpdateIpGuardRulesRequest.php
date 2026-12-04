<?php

declare(strict_types=1);

namespace App\Http\Requests\Admin;

use App\Support\RoleName;
use Illuminate\Foundation\Http\FormRequest;

class UpdateIpGuardRulesRequest extends FormRequest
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
            'paths' => ['nullable', 'string', 'max:5000'],
            'password_attempts' => ['required', 'integer', 'min:0', 'max:30'],
            'usernames' => ['nullable', 'string', 'max:2000'],
        ];
    }
}
