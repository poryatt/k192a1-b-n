<?php

namespace App\Http\Requests\Settings;

use App\Models\RulePack;
use App\Models\RuleValue;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Validator;

class StoreRulePackRequest extends FormRequest
{
    public function authorize(): bool
    {
        $user = $this->user();

        if ($user === null || $user->company_id === null) {
            return false;
        }

        $rulePack = $this->route('rulePack');

        if ($rulePack instanceof RulePack) {
            return $user->can('update', $rulePack);
        }

        return $user->can('create', RulePack::class);
    }

    protected function prepareForValidation(): void
    {
        $code = $this->input('code');
        $title = $this->input('title_fa');
        $effectiveTo = $this->input('effective_to');

        $this->merge([
            'code' => is_string($code) ? strtolower(trim($code)) : $code,
            'title_fa' => is_string($title) ? trim($title) : $title,
            'effective_to' => is_string($effectiveTo) && trim($effectiveTo) === '' ? null : $effectiveTo,
            'is_synthetic' => $this->boolean('is_synthetic'),
        ]);
    }

    /**
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        return [
            'code' => ['required', 'string', 'max:64', 'regex:/^[a-z0-9][a-z0-9._-]*$/'],
            'title_fa' => ['required', 'string', 'max:191'],
            'effective_from' => ['required', 'date_format:Y-m-d'],
            'effective_to' => ['nullable', 'date_format:Y-m-d', 'after_or_equal:effective_from'],
            'is_synthetic' => ['boolean'],
            'source_note' => ['nullable', 'string', 'max:2000', 'required_if:is_synthetic,false'],
            'values' => ['nullable', 'array', 'max:100'],
            'values.*.key' => ['required_with:values', 'string', 'max:96', 'distinct', 'regex:/^[a-z0-9][a-z0-9._-]*$/'],
            'values.*.value_type' => ['required_with:values', Rule::in(RuleValue::TYPES)],
            'values.*.unit' => ['nullable', 'string', 'max:32'],
            'values.*.source_reference' => ['nullable', 'string', 'max:191'],
            'values.*.value_int' => ['nullable', 'integer'],
            'values.*.value_decimal' => ['nullable', 'numeric', 'decimal:0,6'],
            'values.*.value_bool' => ['nullable', 'boolean'],
            'values.*.value_text' => ['nullable', 'string'],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'code.required' => 'کد بستهٔ قواعد الزامی است.',
            'code.max' => 'کد بستهٔ قواعد حداکثر ۶۴ نویسه است.',
            'code.regex' => 'کد فقط می‌تواند شامل حروف کوچک انگلیسی، رقم، نقطه، خط تیره و زیرخط باشد.',
            'title_fa.required' => 'عنوان بستهٔ قواعد الزامی است.',
            'title_fa.max' => 'عنوان بستهٔ قواعد حداکثر ۱۹۱ نویسه است.',
            'effective_from.required' => 'تاریخ شروع اعتبار الزامی است.',
            'effective_from.date_format' => 'تاریخ شروع اعتبار باید به قالب YYYY-MM-DD باشد.',
            'effective_to.date_format' => 'تاریخ پایان اعتبار باید به قالب YYYY-MM-DD باشد.',
            'effective_to.after_or_equal' => 'پایان اعتبار نمی‌تواند قبل از شروع آن باشد.',
            'source_note.required' => 'برای بستهٔ قواعد غیرساختگی، ثبت منبع یا یادداشت مستند الزامی است.',
            'source_note.required_if' => 'برای بستهٔ قواعد غیرساختگی، ثبت منبع یا یادداشت مستند الزامی است.',
            'source_note.max' => 'منبع یا یادداشت مستند حداکثر ۲۰۰۰ نویسه است.',
            'values.array' => 'فهرست مقادیر قاعده معتبر نیست.',
            'values.max' => 'حداکثر ۱۰۰ مقدار برای هر بستهٔ قواعد مجاز است.',
            'values.*.key.required' => 'کلید قاعده الزامی است.',
            'values.*.key.required_with' => 'کلید قاعده الزامی است.',
            'values.*.key.max' => 'کلید قاعده حداکثر ۹۶ نویسه است.',
            'values.*.key.distinct' => 'کلیدهای قواعد در یک بسته نباید تکراری باشند.',
            'values.*.key.regex' => 'کلید قاعده فقط می‌تواند شامل حروف کوچک انگلیسی، رقم، نقطه، خط تیره و زیرخط باشد.',
            'values.*.value_type.required' => 'نوع مقدار قاعده را انتخاب کنید.',
            'values.*.value_type.required_with' => 'نوع مقدار قاعده را انتخاب کنید.',
            'values.*.value_type.in' => 'نوع مقدار قاعده معتبر نیست.',
            'values.*.unit.max' => 'واحد قاعده حداکثر ۳۲ نویسه است.',
            'values.*.source_reference.max' => 'منبع مقدار قاعده حداکثر ۱۹۱ نویسه است.',
        ];
    }

    /**
     * @return array<int, callable>
     */
    public function after(): array
    {
        return [
            function (Validator $validator): void {
                $values = $this->input('values');

                if (! is_array($values)) {
                    return;
                }

                foreach ($values as $index => $row) {
                    if (! is_array($row)) {
                        continue;
                    }

                    foreach (RuleValue::shapeErrors($row, 'values.'.$index.'.') as $field => $message) {
                        if (! $validator->errors()->has($field)) {
                            $validator->errors()->add($field, $message);
                        }
                    }
                }
            },
        ];
    }
}
