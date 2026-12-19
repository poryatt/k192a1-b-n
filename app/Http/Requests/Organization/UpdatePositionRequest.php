<?php

namespace App\Http\Requests\Organization;

use App\Models\Position;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class UpdatePositionRequest extends FormRequest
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
        $position = $this->route('position');

        return [
            'title' => ['required', 'string', 'max:150'],
            'code' => [
                'required', 'string', 'max:30',
                Rule::unique('positions', 'code')
                    ->where('company_id', $companyId)
                    ->ignore($position instanceof Position ? $position->id : null),
            ],
        ];
    }
}
