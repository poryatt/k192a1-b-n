<?php

namespace App\Models;

use App\Models\Concerns\BelongsToCompany;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Support\Facades\Crypt;

class Employee extends Model
{
    use BelongsToCompany, HasFactory;

    /** National ID fields are never mass assignable. */
    protected $fillable = [
        'company_id',
        'employee_no',
        'first_name',
        'last_name',
        'insurance_number',
        'birth_date',
        'hire_date',
        'termination_date',
        'status',
        'branch_id',
        'department_id',
        'position_id',
    ];

    protected $hidden = ['national_id_encrypted', 'national_id_hash'];

    protected $appends = ['full_name', 'masked_national_id'];

    protected function casts(): array
    {
        return [
            'birth_date' => 'date',
            'hire_date' => 'date',
            'termination_date' => 'date',
        ];
    }

    public function setNationalId(string $value): void
    {
        $normalized = preg_replace('/\D/', '', $value) ?? '';

        $this->attributes['national_id_encrypted'] = Crypt::encryptString($normalized);
        $this->attributes['national_id_hash'] = self::hashNationalId($normalized);
        $this->attributes['national_id_last4'] = substr($normalized, -4);
    }

    public static function hashNationalId(string $value): string
    {
        $normalized = preg_replace('/\D/', '', $value) ?? '';
        $key = (string) config('privacy.national_id_hash_key');

        return hash_hmac('sha256', $normalized, $key);
    }

    public function getFullNameAttribute(): string
    {
        return trim($this->first_name.' '.$this->last_name);
    }

    public function getMaskedNationalIdAttribute(): string
    {
        return '••••••'.$this->national_id_last4;
    }

    public function getFullNationalIdAttribute(): ?string
    {
        if ($this->national_id_encrypted === null) {
            return null;
        }

        return Crypt::decryptString($this->national_id_encrypted);
    }

    public function branch(): BelongsTo
    {
        return $this->belongsTo(Branch::class);
    }

    public function department(): BelongsTo
    {
        return $this->belongsTo(Department::class);
    }

    public function position(): BelongsTo
    {
        return $this->belongsTo(Position::class);
    }

    public function contracts(): HasMany
    {
        return $this->hasMany(Contract::class);
    }
}
