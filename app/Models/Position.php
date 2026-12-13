<?php

namespace App\Models;

use App\Models\Concerns\BelongsToCompany;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Position extends Model
{
    use BelongsToCompany, HasFactory;

    protected $fillable = ['company_id', 'title', 'code'];

    public function employees(): HasMany
    {
        return $this->hasMany(Employee::class);
    }
}
