<?php

namespace App\Http\Requests\People;

use App\Models\Employee;
use App\Support\NationalId;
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
                if (! NationalId::isValid((string) $value)) {
                    $fail('کد ملی واردشده معتبر نیست؛ رقم کنترل آن را بررسی کنید.');

                    return;
                }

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

        $rules['insurance_number'] = [
            'nullable', 'string', 'regex:/^\d{8}$/',
            Rule::unique('employees', 'insurance_number')
                ->where('company_id', $companyId)
                ->ignore($employee?->id),
        ];

        return $rules;
    }
}
