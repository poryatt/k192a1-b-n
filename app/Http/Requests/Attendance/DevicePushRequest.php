<?php

namespace App\Http\Requests\Attendance;

use App\Http\Middleware\AuthenticateAttendanceDevice;
use App\Models\AttendanceDeviceToken;
use Illuminate\Contracts\Validation\Validator;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Http\Exceptions\HttpResponseException;
use Illuminate\Validation\Rule;

class DevicePushRequest extends FormRequest
{
    public const INVALID_MESSAGE = 'محتوای ارسالی دستگاه معتبر نیست.';

    public function authorize(): bool
    {
        return $this->attributes->get('attendance_device_token') instanceof AttendanceDeviceToken;
    }

    public function rules(): array
    {
        $companyId = $this->attributes->get('attendance_device_company_id');

        return [
            'pay_period_id' => [
                'required',
                'integer',
                Rule::exists('pay_periods', 'id')->where(fn ($query) => $query->where('company_id', $companyId)),
            ],
            'format' => ['required', 'string', 'in:csv,json'],
            'csv' => ['nullable', 'required_if:format,csv', 'string', 'max:2097152'],
            'rows' => ['nullable', 'required_if:format,json', 'array', 'max:5000'],
            'rows.*.employee_no' => ['required_with:rows', 'string', 'max:64'],
            'rows.*.work_date' => ['nullable', 'string', 'max:32'],
            'rows.*.check_in' => ['nullable', 'string', 'max:32'],
            'rows.*.check_out' => ['nullable', 'string', 'max:32'],
        ];
    }

    public function messages(): array
    {
        return [
            'pay_period_id.required' => 'شناسهٔ دورهٔ کارکرد الزامی است.',
            'pay_period_id.exists' => 'دورهٔ کارکرد انتخاب‌شده در همین شرکت ثبت نشده است.',
            'format.in' => 'قالب ارسال باید csv یا json باشد.',
            'csv.required_if' => 'برای قالب csv، مقدار content/متن CSV الزامی است.',
            'csv.max' => 'حجم محتوای ارسالی بیش از ۲ مگابایت است.',
            'rows.required_if' => 'برای قالب json، آرایهٔ rows الزامی است.',
            'rows.array' => 'ردیف‌های ارسال باید آرایه باشند.',
            'rows.max' => 'حداکثر ۵۰۰۰ ردیف در هر ارسال مجاز است.',
            'rows.*.employee_no.max' => 'کد پرسنلی حداکثر ۶۴ نویسه است.',
            'rows.*.work_date.max' => 'مقدار تاریخ/ساعت حداکثر ۳۲ نویسه است.',
            'rows.*.check_in.max' => 'مقدار تاریخ/ساعت حداکثر ۳۲ نویسه است.',
            'rows.*.check_out.max' => 'مقدار تاریخ/ساعت حداکثر ۳۲ نویسه است.',
        ];
    }

    protected function failedAuthorization(): void
    {
        throw new HttpResponseException(response()->json(
            ['message' => AuthenticateAttendanceDevice::MESSAGE],
            403,
            ['Cache-Control' => 'no-store', 'X-Content-Type-Options' => 'nosniff'],
            JSON_UNESCAPED_UNICODE,
        ));
    }

    protected function failedValidation(Validator $validator): void
    {
        throw new HttpResponseException(response()->json(
            ['message' => self::INVALID_MESSAGE, 'errors' => $validator->errors()->toArray()],
            422,
            ['Cache-Control' => 'no-store', 'X-Content-Type-Options' => 'nosniff'],
            JSON_UNESCAPED_UNICODE,
        ));
    }
}
