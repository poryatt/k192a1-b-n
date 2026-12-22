<?php

namespace App\Models\Concerns;

use App\Models\AuditLog;
use App\Models\Company;
use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Facades\Auth;

/**
 * Enforces tenant isolation for every query and new record.
 *
 * Authenticated users are always scoped to their company; an authenticated
 * user without a company is scoped to zero rows and cannot create tenant rows.
 * Unauthenticated console/seeders keep explicit company control.
 */
trait BelongsToCompany
{
    protected static function bootBelongsToCompany(): void
    {
        static::addGlobalScope('company', function (Builder $builder): void {
            if (! Auth::check()) {
                return;
            }

            $companyId = Auth::user()?->company_id;

            if ($companyId === null) {
                $builder->whereRaw('1 = 0');

                return;
            }

            $builder->where($builder->getModel()->getTable().'.company_id', $companyId);
        });

        static::creating(function (Model $model): void {
            if (! Auth::check()) {
                return;
            }

            $authCompanyId = Auth::user()?->company_id;
            $modelCompanyId = $model->getAttribute('company_id');

            if ($authCompanyId === null) {
                // Audit rows with a nullable company_id still record system
                // events (for example a companyless user's logout).
                if ($model instanceof AuditLog && $modelCompanyId === null) {
                    return;
                }

                throw new AuthorizationException('حساب کاربری به هیچ شرکتی متصل نیست.');
            }

            if ($modelCompanyId === null) {
                $model->setAttribute('company_id', $authCompanyId);
            }
        });
    }

    public function company(): BelongsTo
    {
        return $this->belongsTo(Company::class);
    }
}
