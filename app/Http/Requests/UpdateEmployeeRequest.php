<?php

namespace App\Http\Requests;

use App\Models\Employee;
use Illuminate\Validation\Rule;

class UpdateEmployeeRequest extends StoreEmployeeRequest
{
    public function authorize(): bool
    {
        $employee = $this->route('employee');

        return $employee instanceof Employee
            && ($this->user()?->can('update', $employee) ?? false);
    }

    /**
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        $rules = parent::rules();
        $employee = $this->route('employee');
        $companyId = $this->user()?->company_id;

        $rules['employee_no'] = [
            'required', 'string', 'max:30',
            Rule::unique('employees', 'employee_no')
                ->where('company_id', $companyId)
                ->ignore($employee?->id),
        ];

        $rules['national_id'] = [
            'nullable', 'string', 'regex:/^\d{10}$/',
            function (string $attribute, mixed $value, \Closure $fail) use ($companyId, $employee): void {
                $hash = Employee::hashNationalId((string) $value);
                $exists = Employee::withoutGlobalScopes()
                    ->where('company_id', $companyId)
                    ->where('national_id_hash', $hash)
                    ->whereKeyNot($employee?->id)
                    ->exists();

                if ($exists) {
                    $fail('کارمندی با این کد ملی در این شرکت ثبت شده است.');
                }
            },
        ];

        return $rules;
    }
}
