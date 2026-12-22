<?php

namespace App\Http\Requests\Organization;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class StoreDepartmentRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()?->can('organization.manage') ?? false;
    }

    protected function prepareForValidation(): void
    {
        $this->merge([
            'name' => trim((string) $this->input('name')),
        ]);
    }

    /**
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        $companyId = $this->user()?->company_id;
        $parentId = $this->input('parent_id');

        return [
            'name' => [
                'required', 'string', 'max:150',
                Rule::unique('departments', 'name')
                    ->where('company_id', $companyId)
                    ->where(fn ($query) => $parentId === null || $parentId === ''
                        ? $query->whereNull('parent_id')
                        : $query->where('parent_id', (int) $parentId)),
            ],
            'branch_id' => ['nullable', 'integer', Rule::exists('branches', 'id')->where('company_id', $companyId)],
            'parent_id' => ['nullable', 'integer', Rule::exists('departments', 'id')->where('company_id', $companyId)],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'name.required' => 'نام واحد را وارد کنید.',
            'name.max' => 'نام واحد حداکثر ۱۵۰ نویسه است.',
            'name.unique' => 'واحدی با این نام در همین سطح وجود دارد.',
            'branch_id.exists' => 'شعبه انتخاب‌شده متعلق به این شرکت نیست.',
            'parent_id.integer' => 'واحد والد نامعتبر است.',
            'parent_id.exists' => 'واحد والد انتخاب‌شده متعلق به این شرکت نیست.',
            'parent_id.not_in' => 'واحد نمی‌تواند والد خودش باشد.',
        ];
    }
}
