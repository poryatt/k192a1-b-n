<?php

namespace App\Http\Requests\Organization;

use App\Models\Department;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class UpdateDepartmentRequest extends FormRequest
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
        $department = $this->route('department');

        return [
            'name' => [
                'required', 'string', 'max:150',
                Rule::unique('departments', 'name')
                    ->where('company_id', $companyId)
                    ->whereNull('parent_id')
                    ->ignore($department instanceof Department ? $department->id : null),
            ],
            'branch_id' => ['nullable', Rule::exists('branches', 'id')->where('company_id', $companyId)],
        ];
    }
}
