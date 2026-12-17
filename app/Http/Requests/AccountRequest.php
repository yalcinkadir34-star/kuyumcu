<?php

namespace App\Http\Requests;

use App\Enums\AccountType;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class AccountRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    protected function prepareForValidation(): void
    {
        $this->merge(['is_active' => $this->boolean('is_active')]);

        // Boş bırakılırsa giriş işçiliği yok
        if ($this->exists('entry_labor_milyem') && blank($this->input('entry_labor_milyem'))) {
            $this->merge(['entry_labor_milyem' => 0]);
        }
    }

    public function rules(): array
    {
        return [
            'type' => ['required', Rule::enum(AccountType::class)],
            'name' => ['required', 'string', 'max:255'],
            'contact_person' => ['nullable', 'string', 'max:255'],
            'phone' => ['nullable', 'string', 'max:30'],
            'email' => ['nullable', 'email', 'max:255'],
            'tax_office' => ['nullable', 'string', 'max:100'],
            'tax_number' => ['nullable', 'string', 'max:20'],
            'address' => ['nullable', 'string', 'max:1000'],
            'notes' => ['nullable', 'string', 'max:2000'],
            'entry_labor_milyem' => ['sometimes', 'integer', 'min:0', 'max:80'],
            'is_active' => ['boolean'],
        ];
    }

    public function attributes(): array
    {
        return ['entry_labor_milyem' => 'giriş işçiliği'];
    }
}
