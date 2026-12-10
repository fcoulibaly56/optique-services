<?php

namespace App\Http\Requests\Admin;

use App\Support\PhoneNumber;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;

class StoreCustomerRequest extends FormRequest
{
    /**
     * Determine if the user is authorized to make this request.
     */
   public function authorize(): bool { return true; }

    /**
     * Avant la validation : on ramène le numéro au format stocké (8 chiffres).
     * Si le numéro est invalide, on garde la saisie brute pour que la règle "regex" ci-dessous échoue.
     */
    protected function prepareForValidation(): void
    {
        if ($this->filled('phone')) {
            $this->merge(['phone' => PhoneNumber::normalize($this->input('phone')) ?? $this->input('phone')]);
        }
    }

public function rules(): array
{
    return [
        'first_name' => 'required|string|max:255',
        'last_name' => 'required|string|max:255',
        'phone' => 'required|string|regex:/^\d{8}$/|unique:customers,phone,' . $this->customer?->id,
        'email' => 'nullable|email|max:255',
        'profession' => 'nullable|string|max:255',
        'address' => 'nullable|string|max:255',
        'birth_date' => 'nullable|date',
    ];
}

public function messages(): array
{
    return ['phone.regex' => 'Entrez un numéro malien valide (8 chiffres).'];
}

}
