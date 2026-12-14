<?php

namespace App\Models;

use Database\Factories\CompanyFactory;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Company extends Model
{
    /** @use HasFactory<CompanyFactory> */
    use HasFactory;

    protected $fillable = [
        'name',
        'national_id',
        'registration_no',
        'insurance_no',
        'tax_no',
        'housing_basis',
        'housing_custom_rial',
        'insurance_total_basis',
        'rounding_policy',
        'workweek',
        'timezone',
        'status',
    ];

    protected function casts(): array
    {
        return [
            'workweek' => 'array',
            'housing_custom_rial' => 'integer',
            'insurance_total_basis' => 'integer',
        ];
    }

    public function branches(): HasMany
    {
        return $this->hasMany(Branch::class);
    }

    public function departments(): HasMany
    {
        return $this->hasMany(Department::class);
    }

    public function positions(): HasMany
    {
        return $this->hasMany(Position::class);
    }

    public function employees(): HasMany
    {
        return $this->hasMany(Employee::class);
    }

    public function users(): HasMany
    {
        return $this->hasMany(User::class);
    }

    public function contracts(): HasMany
    {
        return $this->hasMany(Contract::class);
    }

    public function allowanceTypes(): HasMany
    {
        return $this->hasMany(AllowanceType::class);
    }
}
