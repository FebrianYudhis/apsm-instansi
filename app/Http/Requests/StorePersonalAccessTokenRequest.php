<?php

namespace App\Http\Requests;

use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class StorePersonalAccessTokenRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user() !== null;
    }

    /**
     * @return array<string, ValidationRule|array<mixed>|string>
     */
    public function rules(): array
    {
        return [
            'name' => ['required', 'string', 'max:100'],
            'abilities' => ['required', 'array', 'min:1'],
            'abilities.*' => ['string', Rule::in(array_keys(config('api-abilities')))],
            'current_password' => ['required', 'current_password'],
            'expires_in_days' => [
                'required',
                'integer',
                Rule::in([30, 90, 365]),
            ],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'abilities.required' => 'Pilih minimal satu ability.',
            'abilities.min' => 'Pilih minimal satu ability.',
            'abilities.*.in' => 'Ability yang dipilih tidak valid.',
            'current_password.current_password' => 'Kata sandi saat ini tidak sesuai.',
            'expires_in_days.in' => 'Masa berlaku token tidak valid.',
        ];
    }
}
