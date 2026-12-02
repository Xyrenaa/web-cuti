<?php

namespace App\Http\Requests;

use App\Models\User;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class ProfileUpdateRequest extends FormRequest
{
    /**
     * Get the validation rules that apply to the request.
     *
     * @return array<string, ValidationRule|array<mixed>|string>
     */
  public function rules(): array
{
    return [
        'name'    => ['required', 'string', 'max:255'],
        'email'   => [
            'required', 'string', 'lowercase', 'email', 'max:255',
            Rule::unique(User::class)->ignore($this->user()->id),
        ],
        'telepon' => ['nullable', 'regex:/^(\+62|62|0)8[0-9]{8,12}$/'],
    ];
}

public function messages(): array
{
    return ['telepon.regex' => 'Nomor telepon tidak valid. Contoh: 081234567890'];
}
    protected function prepareForValidation(): void
{
    if ($this->filled('telepon')) {
        $this->merge(['telepon' => preg_replace('/[\s\-().]/', '', (string) $this->telepon)]);
    }
}
}
