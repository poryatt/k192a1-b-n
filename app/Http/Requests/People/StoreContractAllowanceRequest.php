<?php

namespace App\Http\Requests\People;

use App\Models\AllowanceType;
use App\Models\Contract;
use App\Models\ContractAllowance;
use Carbon\CarbonImmutable;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Validator;

class StoreContractAllowanceRequest extends FormRequest
{
    public function authorize(): bool
    {
        $contract = $this->route('contract');
        $user = $this->user();

        return $contract instanceof Contract
            && $user !== null
            && $user->company_id === $contract->company_id
            && ($user->can('allowances.manage') ?? false);
    }

    protected function prepareForValidation(): void
    {
        // The allowance type of an existing value is immutable; ignore any
        // tampered type id and keep validation aligned with the stored type.
        $allowance = $this->route('allowance');

        if ($allowance instanceof ContractAllowance) {
            $this->merge(['allowance_type_id' => $allowance->allowance_type_id]);
        }
    }

    /**
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        $companyId = $this->user()?->company_id;

        return [
            'allowance_type_id' => [
                'required', 'integer',
                Rule::exists('allowance_types', 'id')->where('company_id', $companyId),
            ],
            'amount_rial' => ['nullable', 'integer', 'min:0', 'max:9000000000000'],
            'percent' => ['nullable', 'numeric', 'between:0,100', 'decimal:0,2'],
            'effective_from' => ['required', 'date'],
            'effective_to' => ['nullable', 'date', 'after_or_equal:effective_from'],
            'source' => ['required', 'string', 'max:200'],
        ];
    }

    /**
     * Cross-field rules depend on the selected allowance type.
     *
     * @return array<int, callable>
     */
    public function after(): array
    {
        return [
            function (Validator $validator): void {
                $type = AllowanceType::withoutGlobalScopes()
                    ->where('company_id', $this->user()?->company_id)
                    ->find($this->input('allowance_type_id'));

                if ($type === null) {
                    return;
                }

                $this->validateCalculationMode($validator, $type);

                if (! $validator->errors()->has('effective_from') && ! $validator->errors()->has('effective_to')) {
                    $this->validateTypeWindow($validator, $type);
                }
            },
        ];
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'source.required' => 'منبع یا مستند مقدار مزایا الزامی است.',
            'effective_from.required' => 'تاریخ اثر مزایا الزامی است.',
            'effective_to.after_or_equal' => 'تاریخ پایان مزایا نمی‌تواند قبل از تاریخ اثر باشد.',
            'percent.between' => 'درصد مزایا باید بین ۰ تا ۱۰۰ باشد.',
            'percent.decimal' => 'درصد مزایا حداکثر دو رقم اعشار می‌تواند داشته باشد.',
            'percent.numeric' => 'درصد مزایا باید عدد باشد.',
            'amount_rial.integer' => 'مبلغ مزایا باید عدد صحیح و به ریال باشد.',
            'amount_rial.min' => 'مبلغ مزایا نمی‌تواند منفی باشد.',
            'allowance_type_id.exists' => 'نوع مزایای انتخاب‌شده در این شرکت وجود ندارد.',
        ];
    }

    protected function validateCalculationMode(Validator $validator, AllowanceType $type): void
    {
        if ($type->calc_type === 'fixed') {
            if (! $this->filled('amount_rial')) {
                $validator->errors()->add('amount_rial', 'برای مزایای مبلغی، مبلغ به ریال الزامی است.');
            }

            if ($this->filled('percent')) {
                $validator->errors()->add('percent', 'برای مزایای مبلغی، درصد قابل قبول نیست.');
            }

            return;
        }

        if ($type->calc_type === 'percent') {
            if (! $this->filled('percent')) {
                $validator->errors()->add('percent', 'برای مزایای درصدی، درصد الزامی است.');
            }

            if ($this->filled('amount_rial')) {
                $validator->errors()->add('amount_rial', 'برای مزایای درصدی، مبلغ ریالی قابل قبول نیست.');
            }

            return;
        }

        $validator->errors()->add(
            'allowance_type_id',
            'نوع محاسبهٔ «فرمولی» در این نسخه پشتیبانی نمی‌شود؛ نوع مبلغی یا درصدی انتخاب کنید.',
        );
    }

    protected function validateTypeWindow(Validator $validator, AllowanceType $type): void
    {
        $from = CarbonImmutable::parse((string) $this->input('effective_from'))->startOfDay();
        $to = $this->filled('effective_to')
            ? CarbonImmutable::parse((string) $this->input('effective_to'))->startOfDay()
            : null;

        if ($from->lessThan($type->effective_from)) {
            $validator->errors()->add(
                'effective_from',
                'تاریخ اثر مزایا نمی‌تواند قبل از شروع اعتبار نوع مزایا باشد.',
            );
        }

        if ($type->effective_to !== null) {
            if ($to === null) {
                $validator->errors()->add(
                    'effective_to',
                    'برای نوع مزایای دارای تاریخ پایان اعتبار، تاریخ پایان اثر الزامی است.',
                );
            } elseif ($to->greaterThan($type->effective_to)) {
                $validator->errors()->add(
                    'effective_to',
                    'تاریخ پایان مزایا نمی‌تواند بعد از پایان اعتبار نوع مزایا باشد.',
                );
            }
        }
    }
}
