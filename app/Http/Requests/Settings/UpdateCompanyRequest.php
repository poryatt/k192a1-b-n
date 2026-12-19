<?php

namespace App\Http\Requests\Settings;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class UpdateCompanyRequest extends FormRequest
{
    public function authorize(): bool
    {
        $user = $this->user();
        $company = $user?->company;

        return $user !== null
            && $company !== null
            && $user->can('update', $company);
    }

    /**
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        $companyId = $this->user()?->company?->id;

        return [
            'name' => ['required', 'string', 'max:200'],
            'national_id' => [
                'required', 'string', 'max:20',
                Rule::unique('companies', 'national_id')->ignore($companyId),
            ],
            'registration_no' => [
                'nullable', 'string', 'max:30',
                Rule::unique('companies', 'registration_no')->ignore($companyId),
            ],
            'insurance_no' => ['nullable', 'string', 'max:30'],
            'tax_no' => ['nullable', 'string', 'max:30'],
        ];
    }
}
