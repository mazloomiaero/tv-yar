<?php

declare(strict_types=1);

namespace App\Http\Requests\Technician;

use App\Models\Technician;
use App\Models\User;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class UpdateProfileRequest extends FormRequest
{
    public function authorize(): bool
    {
        $user = $this->user('web');
        if (! $user instanceof User) {
            return false;
        }

        return Technician::forUser($user) instanceof Technician;
    }

    /**
     * @return array<string, list<mixed>>
     */
    public function rules(): array
    {
        $user = $this->user('web');
        $userId = $user instanceof User ? $user->id : 0;

        return [
            'first_name' => ['required', 'string', 'max:100'],
            'last_name' => ['required', 'string', 'max:100'],
            'mobile' => [
                'required',
                'string',
                'size:11',
                'regex:/^09\d{9}$/',
                Rule::unique(User::class, 'username')->ignore($userId > 0 ? $userId : null),
            ],
            'password' => ['nullable', 'string', 'min:4', 'confirmed'],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'mobile.size' => 'تلفن همراه باید دقیقاً ۱۱ رقم باشد.',
            'mobile.regex' => 'تلفن همراه باید عدد باشد و با ۰۹ شروع شود.',
            'password.min' => 'رمز عبور باید حداقل ۴ نویسه باشد.',
            'password.confirmed' => 'تأیید رمز عبور مطابقت ندارد.',
        ];
    }

    /**
     * @return array<string, string>
     */
    public function attributes(): array
    {
        return [
            'first_name' => 'نام',
            'last_name' => 'نام خانوادگی',
            'mobile' => 'شماره همراه',
            'password' => 'رمز عبور',
        ];
    }

    /**
     * @return array{
     *     name: string,
     *     first_name: string,
     *     last_name: string,
     *     mobile: string,
     *     username: string,
     *     password: ?string
     * }
     */
    public function profilePayload(): array
    {
        $validated = $this->validated();

        return [
            'name' => trim($validated['first_name'].' '.$validated['last_name']),
            'first_name' => $validated['first_name'],
            'last_name' => $validated['last_name'],
            'mobile' => $validated['mobile'],
            'username' => $validated['mobile'],
            'password' => isset($validated['password']) && $validated['password'] !== ''
                ? $validated['password']
                : null,
        ];
    }
}
