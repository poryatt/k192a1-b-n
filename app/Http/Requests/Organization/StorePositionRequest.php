<?php

namespace App\Http\Requests\Organization;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class StorePositionRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()?->can('organization.manage') ?? false;
    }

    /**
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        $companyId = $this->user()?->company_id;

        return [
            'title' => ['required', 'string', 'max:150'],
            'code' => [
                'required', 'string', 'max:30',
                Rule::unique('positions', 'code')->where('company_id', $companyId),
            ],
        ];
    }
}
