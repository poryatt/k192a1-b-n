<?php

namespace App\Http\Requests\Attendance;

use App\Models\AttendanceImportPreview;
use Illuminate\Foundation\Http\FormRequest;

class CommitAttendanceImportPreviewRequest extends FormRequest
{
    public function authorize(): bool
    {
        $preview = $this->route('preview');

        return $preview instanceof AttendanceImportPreview
            && ($this->user()?->can('commit', $preview) ?? false);
    }

    /**
     * Mapping structure is validated against the stored headers by the preview
     * service so errors use the same Persian field labels as the preview page.
     *
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        return [];
    }
}
