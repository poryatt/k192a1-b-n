<?php

namespace App\Models;

use App\Models\Concerns\BelongsToCompany;
use App\Support\NationalId;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Facades\Crypt;

class Dependent extends Model
{
    use BelongsToCompany;

    public const RELATIONS = [
        'child' => 'فرزند',
        'spouse' => 'همسر',
        'parent' => 'والد',
        'other' => 'سایر',
    ];

    public const MAX_PER_EMPLOYEE = 10;

    protected $fillable = [
        'company_id',
        'employee_id',
        'name',
        'relation',
        'birth_date',
        'is_insured',
    ];

    protected $hidden = [
        'national_id_encrypted', 'national_id_hash',
    ];

    protected $appends = ['masked_national_id'];

    protected function casts(): array
    {
        return [
            'birth_date' => 'date',
            'is_insured' => 'boolean',
        ];
    }

    public static function hashNationalId(string $value): string
    {
        $normalized = NationalId::normalize($value);
        $key = (string) config('privacy.national_id_hash_key');

        return hash_hmac('sha256', 'dependent-national-id:'.$normalized, $key);
    }

    public function setNationalId(string $value): void
    {
        $normalized = NationalId::normalize($value);

        $this->attributes['national_id_encrypted'] = Crypt::encryptString($normalized);
        $this->attributes['national_id_hash'] = self::hashNationalId($normalized);
        $this->attributes['national_id_last4'] = substr($normalized, -4);
    }

    public function getFullNationalIdAttribute(): ?string
    {
        if ($this->national_id_encrypted === null) {
            return null;
        }

        return Crypt::decryptString($this->national_id_encrypted);
    }

    public function getMaskedNationalIdAttribute(): ?string
    {
        return $this->national_id_last4 === null ? null : '••••••'.$this->national_id_last4;
    }

    public function employee(): BelongsTo
    {
        return $this->belongsTo(Employee::class);
    }
}
