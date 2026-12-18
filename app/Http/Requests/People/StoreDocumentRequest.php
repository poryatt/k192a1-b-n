<?php

namespace App\Http\Requests\People;

use App\Models\Document;
use App\Models\Employee;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Http\UploadedFile;
use Illuminate\Validation\Rule;

class StoreDocumentRequest extends FormRequest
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
        return [
            'type' => ['required', Rule::in(array_keys(Document::TYPES))],
            'title' => ['nullable', 'string', 'max:150'],
            'file' => [
                'required',
                'file',
                'max:'.Document::MAX_KILOBYTES,
                function (string $attribute, mixed $value, \Closure $fail): void {
                    if (! $value instanceof UploadedFile || ! $value->isValid()) {
                        $fail('فایل بارگذاری‌شده معتبر نیست.');

                        return;
                    }

                    $detected = (new \finfo(FILEINFO_MIME_TYPE))->file($value->getRealPath());
                    $allowed = array_keys(Document::ALLOWED_MIME_EXTENSIONS);

                    // Only content-detected MIME types are trusted; client-supplied
                    // MIME and extension are ignored because both are spoofable.
                    if (! is_string($detected) || ! in_array($detected, $allowed, true)) {
                        $fail('فقط فایل‌های PDF، JPG، PNG و WEBP با محتوای معتبر مجاز هستند.');
                    }
                },
            ],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'type.required' => 'نوع مدرک را انتخاب کنید.',
            'type.in' => 'نوع مدرک انتخاب‌شده معتبر نیست.',
            'title.max' => 'عنوان مدرک نمی‌تواند بیشتر از ۱۵۰ نویسه باشد.',
            'file.required' => 'فایل مدرک را انتخاب کنید.',
            'file.file' => 'فایل بارگذاری‌شده معتبر نیست.',
            'file.max' => 'حجم فایل مدرک نباید بیشتر از ۵ مگابایت باشد.',
        ];
    }
}
