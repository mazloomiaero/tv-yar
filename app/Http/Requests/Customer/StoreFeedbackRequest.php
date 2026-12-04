<?php

declare(strict_types=1);

namespace App\Http\Requests\Customer;

use App\Models\Customer;
use Illuminate\Foundation\Http\FormRequest;

class StoreFeedbackRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user('customer') instanceof Customer;
    }

    /**
     * @return array<string, list<string>>
     */
    public function rules(): array
    {
        return [
            'score' => ['required', 'integer', 'min:1', 'max:10'],
            'comment' => ['nullable', 'string', 'max:5000'],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'score.required' => 'امتیاز را انتخاب کنید.',
            'score.integer' => 'امتیاز باید عدد باشد.',
            'score.min' => 'امتیاز باید بین ۱ تا ۱۰ باشد.',
            'score.max' => 'امتیاز باید بین ۱ تا ۱۰ باشد.',
        ];
    }

    /**
     * @return array{score: string, comment: string|null}
     */
    public function payload(): array
    {
        $validated = $this->validated();

        return [
            'score' => (string) $validated['score'],
            'comment' => $validated['comment'] ?? null,
        ];
    }
}
