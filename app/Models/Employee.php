<?php

namespace App\Models;

use App\Models\Concerns\BelongsToCompany;
use App\Support\Digits;
use App\Support\NationalId;
use App\Support\Sheba;
use Illuminate\Database\Eloquent\Builder;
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
        'bank_name',
        'birth_date',
        'hire_date',
        'termination_date',
        'status',
        'branch_id',
        'department_id',
        'position_id',
    ];

    protected $hidden = [
        'national_id_encrypted', 'national_id_hash',
        'bank_account_encrypted', 'bank_account_hash',
        'sheba_encrypted', 'sheba_hash',
    ];

    protected $appends = [
        'full_name', 'masked_national_id',
        'masked_bank_account', 'masked_sheba',
    ];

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
        $normalized = NationalId::normalize($value);

        $this->attributes['national_id_encrypted'] = Crypt::encryptString($normalized);
        $this->attributes['national_id_hash'] = self::hashNationalId($normalized);
        $this->attributes['national_id_last4'] = substr($normalized, -4);
    }

    public static function hashNationalId(string $value): string
    {
        $normalized = NationalId::normalize($value);
        $key = (string) config('privacy.national_id_hash_key');

        return hash_hmac('sha256', $normalized, $key);
    }

    public function setBankAccount(string $value): void
    {
        $normalized = Digits::only($value);

        $this->attributes['bank_account_encrypted'] = Crypt::encryptString($normalized);
        $this->attributes['bank_account_hash'] = self::hashBankAccount($normalized);
        $this->attributes['bank_account_last4'] = substr($normalized, -4);
    }

    public static function hashBankAccount(string $value): string
    {
        return self::piiHash('bank-account', Digits::only($value));
    }

    public function setSheba(string $value): void
    {
        $normalized = Sheba::normalize($value);

        $this->attributes['sheba_encrypted'] = Crypt::encryptString($normalized);
        $this->attributes['sheba_hash'] = self::hashSheba($normalized);
        $this->attributes['sheba_last4'] = substr($normalized, -4);
    }

    public static function hashSheba(string $value): string
    {
        return self::piiHash('sheba', Sheba::normalize($value));
    }

    private static function piiHash(string $domain, string $normalized): string
    {
        $key = (string) config('privacy.national_id_hash_key');

        return hash_hmac('sha256', $domain.':'.$normalized, $key);
    }

    public function getFullBankAccountAttribute(): ?string
    {
        if ($this->bank_account_encrypted === null) {
            return null;
        }

        return Crypt::decryptString($this->bank_account_encrypted);
    }

    public function getFullShebaAttribute(): ?string
    {
        if ($this->sheba_encrypted === null) {
            return null;
        }

        return Crypt::decryptString($this->sheba_encrypted);
    }

    public function getMaskedBankAccountAttribute(): ?string
    {
        return $this->bank_account_last4 === null ? null : '••••••'.$this->bank_account_last4;
    }

    public function getMaskedShebaAttribute(): ?string
    {
        return $this->sheba_last4 === null ? null : 'IR••••••••••••••••••••'.$this->sheba_last4;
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

    public function scopeSearch(Builder $query, string $term): void
    {
        if ($term === '') {
            return;
        }

        $query->where(function (Builder $inner) use ($term): void {
            $inner->where('first_name', 'like', "%{$term}%")
                ->orWhere('last_name', 'like', "%{$term}%")
                ->orWhere('employee_no', 'like', "%{$term}%");

            if (preg_match('/^\d{10}$/', $term) === 1) {
                $inner->orWhere('national_id_hash', self::hashNationalId($term));
            }
        });
    }

    public function scopeWithStatus(Builder $query, string $status): void
    {
        if (in_array($status, ['active', 'suspended', 'terminated'], true)) {
            $query->where('status', $status);
        }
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

    public function dependents(): HasMany
    {
        return $this->hasMany(Dependent::class);
    }

    public function documents(): HasMany
    {
        return $this->hasMany(Document::class);
    }
}
