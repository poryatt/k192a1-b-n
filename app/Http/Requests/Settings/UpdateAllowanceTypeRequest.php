<?php

namespace App\Http\Requests\Settings;

use App\Models\AllowanceType;
use Illuminate\Foundation\Http\FormRequest;

class UpdateAllowanceTypeRequest extends FormRequest
{
    public function authorize(): bool
    {
        $allowanceType = $this->route('allowanceType');

        return $allowanceType instanceof AllowanceType
            && ($this->user()?->can('update', $allowanceType) ?? false);
    }

    /**
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        return [
            'name' => ['required', 'string', 'max:120'],
            'taxable' => ['sometimes', 'boolean'],
            'insurable' => ['sometimes', 'boolean'],
            'source_note' => ['nullable', 'string', 'max:200'],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'name.required' => 'نام نوع مزایا الزامی است.',
        ];
    }
}
