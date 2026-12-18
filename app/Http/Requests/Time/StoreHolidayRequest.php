<?php

namespace App\Http\Requests\Time;

use App\Models\Holiday;
use App\Support\Jalali;
use Carbon\CarbonImmutable;
use Closure;
use Illuminate\Foundation\Http\FormRequest;

class StoreHolidayRequest extends FormRequest
{
    public function authorize(): bool
    {
        $user = $this->user();

        return $user !== null
            && $user->company_id !== null
            && $user->can('create', Holiday::class);
    }

    /**
     * Accept a Jalali date (Persian digits included) and store canonical
     * Gregorian Y-m-d. ISO dates are accepted for tests and integrations.
     */
    protected function prepareForValidation(): void
    {
        $value = $this->input('holiday_date');

        if (! is_string($value) || trim($value) === '') {
            return;
        }

        $normalized = trim($value);
        $parsed = null;

        if (preg_match('/^(\d{4})-(\d{2})-(\d{2})$/', $normalized, $matches) === 1
            && (int) $matches[1] >= 1700) {
            $date = CarbonImmutable::createFromFormat('!Y-m-d', $normalized);

            if ($date !== null && $date->format('Y-m-d') === $normalized) {
                $parsed = $date;
            }
        }

        $parsed ??= Jalali::parseDate($normalized);

        if ($parsed !== null) {
            $this->merge(['holiday_date' => $parsed->toDateString()]);
        }
    }

    /**
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        $companyId = $this->user()?->company_id;

        return [
            'holiday_date' => [
                'required',
                'date',
                // whereDate is used instead of Rule::unique because a date cast
                // is stored as a datetime string on SQLite.
                function (string $attribute, mixed $value, Closure $fail) use ($companyId): void {
                    $duplicate = Holiday::query()
                        ->withoutGlobalScopes()
                        ->where('company_id', $companyId)
                        ->whereDate('holiday_date', (string) $value)
                        ->exists();

                    if ($duplicate) {
                        $fail('برای این تاریخ قبلاً تعطیلی در همین شرکت ثبت شده است.');
                    }
                },
            ],
            'title_fa' => ['required', 'string', 'max:191'],
            'source_reference' => ['nullable', 'string', 'max:191'],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'holiday_date.required' => 'تاریخ تعطیلی الزامی است.',
            'holiday_date.date' => 'تاریخ تعطیلی باید یک تاریخ شمسی معتبر مانند ۱۴۰۵/۰۱/۰۱ باشد.',
            'title_fa.required' => 'عنوان تعطیلی الزامی است.',
            'title_fa.max' => 'عنوان تعطیلی نمی‌تواند بیش از ۱۹۱ نویسه باشد.',
            'source_reference.max' => 'منبع یا یادداشت نمی‌تواند بیش از ۱۹۱ نویسه باشد.',
        ];
    }
}
