<?php

namespace App\Models;

use App\Models\Concerns\BelongsToCompany;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class Document extends Model
{
    use BelongsToCompany;

    public const TYPES = [
        'contract' => 'قرارداد',
        'id_card' => 'کارت ملی/شناسنامه',
        'education' => 'مدرک تحصیلی',
        'insurance' => 'سابقهٔ بیمه',
        'other' => 'سایر مدارک',
    ];

    /** Detected MIME type => server-side file extension. */
    public const ALLOWED_MIME_EXTENSIONS = [
        'application/pdf' => 'pdf',
        'image/jpeg' => 'jpg',
        'image/png' => 'png',
        'image/webp' => 'webp',
    ];

    public const MAX_KILOBYTES = 5120;

    protected $fillable = [
        'company_id',
        'employee_id',
        'uploaded_by',
        'type',
        'title',
        'original_name',
        'mime_type',
        'size_bytes',
        'path',
        'file_hash',
    ];

    protected $hidden = ['path'];

    protected function casts(): array
    {
        return [
            'size_bytes' => 'integer',
        ];
    }

    public function employee(): BelongsTo
    {
        return $this->belongsTo(Employee::class);
    }

    public function uploader(): BelongsTo
    {
        return $this->belongsTo(User::class, 'uploaded_by');
    }
}
