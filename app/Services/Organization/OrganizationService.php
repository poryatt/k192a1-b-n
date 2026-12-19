<?php

namespace App\Services\Organization;

use App\Models\AuditLog;
use App\Models\Branch;
use App\Models\Department;
use App\Models\Position;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

final class OrganizationService
{
    /**
     * @param  array<string, mixed>  $data
     */
    public function createBranch(int $companyId, array $data): Branch
    {
        $branch = Branch::create($data + ['company_id' => $companyId]);
        AuditLog::record('branch.created', Branch::class, $branch->id, $companyId, after: $branch->only(['name', 'code']));

        return $branch;
    }

    /**
     * @param  array<string, mixed>  $data
     */
    public function updateBranch(int $companyId, Branch $branch, array $data): Branch
    {
        $before = $branch->only(['name', 'code', 'insurance_no', 'address']);
        $branch->update($data);
        AuditLog::record('branch.updated', Branch::class, $branch->id, $companyId, $before, $branch->only(['name', 'code', 'insurance_no', 'address']));

        return $branch;
    }

    public function deleteBranch(int $companyId, Branch $branch): void
    {
        if ($branch->employees()->exists() || $branch->departments()->exists()) {
            throw ValidationException::withMessages([
                'organization' => 'این شعبه دارای کارمند یا واحد سازمانی است و حذف نمی‌شود؛ ابتدا وابستگی‌ها را جابه‌جا یا حذف کنید.',
            ]);
        }

        $before = $branch->only(['name', 'code', 'insurance_no', 'address']);

        DB::transaction(function () use ($branch, $companyId, $before): void {
            AuditLog::record('branch.deleted', Branch::class, $branch->id, $companyId, before: $before);
            $branch->delete();
        });
    }

    /**
     * @param  array<string, mixed>  $data
     */
    public function createDepartment(int $companyId, array $data): Department
    {
        $department = Department::create($data + ['company_id' => $companyId]);
        AuditLog::record('department.created', Department::class, $department->id, $companyId, after: $department->only(['name', 'branch_id']));

        return $department;
    }

    /**
     * @param  array<string, mixed>  $data
     */
    public function updateDepartment(int $companyId, Department $department, array $data): Department
    {
        $before = $department->only(['name', 'branch_id']);
        $department->update($data);
        AuditLog::record('department.updated', Department::class, $department->id, $companyId, $before, $department->only(['name', 'branch_id']));

        return $department;
    }

    public function deleteDepartment(int $companyId, Department $department): void
    {
        if ($department->employees()->exists() || $department->children()->exists()) {
            throw ValidationException::withMessages([
                'organization' => 'این واحد سازمانی دارای کارمند یا واحد زیرمجموعه است و حذف نمی‌شود؛ ابتدا وابستگی‌ها را جابه‌جا یا حذف کنید.',
            ]);
        }

        $before = $department->only(['name', 'branch_id', 'parent_id']);

        DB::transaction(function () use ($department, $companyId, $before): void {
            AuditLog::record('department.deleted', Department::class, $department->id, $companyId, before: $before);
            $department->delete();
        });
    }

    /**
     * @param  array<string, mixed>  $data
     */
    public function createPosition(int $companyId, array $data): Position
    {
        $position = Position::create($data + ['company_id' => $companyId]);
        AuditLog::record('position.created', Position::class, $position->id, $companyId, after: $position->only(['title', 'code']));

        return $position;
    }

    /**
     * @param  array<string, mixed>  $data
     */
    public function updatePosition(int $companyId, Position $position, array $data): Position
    {
        $before = $position->only(['title', 'code']);
        $position->update($data);
        AuditLog::record('position.updated', Position::class, $position->id, $companyId, $before, $position->only(['title', 'code']));

        return $position;
    }

    public function deletePosition(int $companyId, Position $position): void
    {
        if ($position->employees()->exists()) {
            throw ValidationException::withMessages([
                'organization' => 'این عنوان شغلی دارای کارمند است و حذف نمی‌شود؛ ابتدا کارکنان را به عنوان دیگری منتقل کنید.',
            ]);
        }

        $before = $position->only(['title', 'code']);

        DB::transaction(function () use ($position, $companyId, $before): void {
            AuditLog::record('position.deleted', Position::class, $position->id, $companyId, before: $before);
            $position->delete();
        });
    }
}
