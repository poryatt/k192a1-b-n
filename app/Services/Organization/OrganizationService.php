<?php

namespace App\Services\Organization;

use App\Models\AuditLog;
use App\Models\Branch;
use App\Models\Company;
use App\Models\Department;
use App\Models\Position;
use App\Models\User;
use App\Services\Identity\UserService;
use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

final class OrganizationService
{
    private const MINIMUM_UNITS_ERROR = 'شرکت باید حداقل دو شعبه یا واحد سازمانی داشته باشد؛ حذف این مورد مجاز نیست.';

    public function __construct(private readonly UserService $users) {}

    /**
     * @param  array<string, mixed>  $data
     */
    public function createBranch(int $companyId, array $data): Branch
    {
        return DB::transaction(function () use ($companyId, $data): Branch {
            $this->lockCompany($companyId);

            $branch = Branch::create(array_merge(
                array_intersect_key($data, array_flip(['name', 'code', 'insurance_no', 'address'])),
                ['company_id' => $companyId],
            ));
            AuditLog::record('branch.created', Branch::class, $branch->id, $companyId, after: $branch->only(['name', 'code']));

            return $branch;
        });
    }

    /**
     * @param  array<string, mixed>  $data
     */
    public function updateBranch(int $companyId, Branch $branch, array $data): Branch
    {
        return DB::transaction(function () use ($companyId, $branch, $data): Branch {
            $this->lockCompany($companyId);

            $before = $branch->only(['name', 'code', 'insurance_no', 'address']);
            $branch->update(array_intersect_key($data, array_flip(['name', 'code', 'insurance_no', 'address'])));
            AuditLog::record('branch.updated', Branch::class, $branch->id, $companyId, $before, $branch->only(['name', 'code', 'insurance_no', 'address']));

            return $branch;
        });
    }

    public function deleteBranch(int $companyId, Branch $branch): ?string
    {
        return DB::transaction(function () use ($companyId, $branch): ?string {
            $this->lockCompany($companyId);

            if ($this->unitCount($companyId) <= 2) {
                return self::MINIMUM_UNITS_ERROR;
            }

            if ($branch->employees()->exists() || $branch->departments()->exists()) {
                return 'این شعبه دارای کارمند یا واحد سازمانی است و حذف نمی‌شود؛ ابتدا وابستگی‌ها را جابه‌جا یا حذف کنید.';
            }

            $before = $branch->only(['name', 'code', 'insurance_no', 'address']);

            AuditLog::record('branch.deleted', Branch::class, $branch->id, $companyId, before: $before);
            $branch->delete();

            return null;
        });
    }

    /**
     * @param  array<string, mixed>  $data
     */
    public function createDepartment(int $companyId, array $data): Department
    {
        return DB::transaction(function () use ($companyId, $data): Department {
            $this->lockCompany($companyId);

            $name = (string) ($data['name'] ?? '');
            $parentId = $this->normalizeNullableInt($data['parent_id'] ?? null);
            $branchId = $this->normalizeNullableInt($data['branch_id'] ?? null);

            $this->assertValidParent($companyId, $parentId, null);

            if ($this->departmentNameTaken($companyId, $name, $parentId, null)) {
                throw ValidationException::withMessages([
                    'name' => 'واحدی با این نام در همین سطح وجود دارد.',
                ]);
            }

            $department = Department::create([
                'company_id' => $companyId,
                'branch_id' => $branchId,
                'parent_id' => $parentId,
                'name' => $name,
            ]);
            AuditLog::record('department.created', Department::class, $department->id, $companyId, after: $department->only(['name', 'branch_id', 'parent_id']));

            return $department;
        });
    }

    /**
     * @param  array<string, mixed>  $data
     */
    public function updateDepartment(int $companyId, Department $department, array $data): Department
    {
        return DB::transaction(function () use ($companyId, $department, $data): Department {
            $this->lockCompany($companyId);

            $name = array_key_exists('name', $data) ? (string) $data['name'] : $department->name;
            $parentId = array_key_exists('parent_id', $data)
                ? $this->normalizeNullableInt($data['parent_id'])
                : $department->parent_id;
            $branchId = array_key_exists('branch_id', $data)
                ? $this->normalizeNullableInt($data['branch_id'])
                : $department->branch_id;

            $this->assertValidParent($companyId, $parentId, $department->id);

            if ($this->departmentNameTaken($companyId, $name, $parentId, $department->id)) {
                throw ValidationException::withMessages([
                    'name' => 'واحدی با این نام در همین سطح وجود دارد.',
                ]);
            }

            $before = $department->only(['name', 'branch_id', 'parent_id']);
            $department->update([
                'name' => $name,
                'branch_id' => $branchId,
                'parent_id' => $parentId,
            ]);
            AuditLog::record('department.updated', Department::class, $department->id, $companyId, $before, $department->only(['name', 'branch_id', 'parent_id']));

            return $department;
        });
    }

    public function deleteDepartment(int $companyId, Department $department): ?string
    {
        return DB::transaction(function () use ($companyId, $department): ?string {
            $this->lockCompany($companyId);

            if ($this->unitCount($companyId) <= 2) {
                return self::MINIMUM_UNITS_ERROR;
            }

            if ($department->employees()->exists() || $department->children()->exists()) {
                return 'این واحد سازمانی دارای کارمند یا واحد زیرمجموعه است و حذف نمی‌شود؛ ابتدا وابستگی‌ها را جابه‌جا یا حذف کنید.';
            }

            $before = $department->only(['name', 'branch_id', 'parent_id']);

            AuditLog::record('department.deleted', Department::class, $department->id, $companyId, before: $before);
            $department->delete();

            return null;
        });
    }

    /**
     * @param  array<string, mixed>  $data
     */
    public function createPosition(int $companyId, array $data): Position
    {
        return DB::transaction(function () use ($companyId, $data): Position {
            $this->lockCompany($companyId);

            $position = Position::create(array_merge(
                array_intersect_key($data, array_flip(['title', 'code'])),
                ['company_id' => $companyId],
            ));
            AuditLog::record('position.created', Position::class, $position->id, $companyId, after: $position->only(['title', 'code']));

            return $position;
        });
    }

    /**
     * @param  array<string, mixed>  $data
     */
    public function updatePosition(int $companyId, Position $position, array $data): Position
    {
        return DB::transaction(function () use ($companyId, $position, $data): Position {
            $this->lockCompany($companyId);

            $before = $position->only(['title', 'code']);
            $position->update(array_intersect_key($data, array_flip(['title', 'code'])));
            AuditLog::record('position.updated', Position::class, $position->id, $companyId, $before, $position->only(['title', 'code']));

            return $position;
        });
    }

    public function deletePosition(int $companyId, Position $position): ?string
    {
        return DB::transaction(function () use ($companyId, $position): ?string {
            $this->lockCompany($companyId);

            if ($position->employees()->exists()) {
                return 'این عنوان شغلی دارای کارمند است و حذف نمی‌شود؛ ابتدا کارکنان را به عنوان دیگری منتقل کنید.';
            }

            $before = $position->only(['title', 'code']);

            AuditLog::record('position.deleted', Position::class, $position->id, $companyId, before: $before);
            $position->delete();

            return null;
        });
    }

    /**
     * @param  array<string, mixed>  $data
     */
    public function updateCompany(int $companyId, Company $company, array $data): Company
    {
        if ($company->id !== $companyId) {
            throw new AuthorizationException('به‌روزرسانی اطلاعات شرکت دیگری مجاز نیست.');
        }

        return DB::transaction(function () use ($companyId, $data): Company {
            $locked = $this->lockCompany($companyId);
            $data = array_intersect_key($data, array_flip(['name', 'national_id', 'registration_no', 'insurance_no', 'tax_no']));

            $before = $locked->only(array_keys($data));
            $locked->update($data);
            AuditLog::record(
                'company.updated',
                Company::class,
                $locked->id,
                $companyId,
                $before,
                $locked->only(array_keys($data)),
            );

            return $locked;
        });
    }

    /**
     * @param  array<string, mixed>  $data
     * @return array{company: Company, branch: Branch, department: Department, owner: User}
     */
    public function onboardCompany(array $data): array
    {
        return DB::transaction(function () use ($data): array {
            $company = Company::query()->create([
                'name' => $data['company_name'],
                'national_id' => $data['national_id'],
                'registration_no' => $data['registration_no'],
                'timezone' => 'Asia/Tehran',
                'status' => 'active',
            ]);

            $branch = $this->createBranch($company->id, [
                'name' => 'دفتر مرکزی',
                'code' => 'HQ',
            ]);

            $department = $this->createDepartment($company->id, [
                'name' => 'واحد مرکزی',
                'branch_id' => $branch->id,
                'parent_id' => null,
            ]);

            $owner = $this->users->create($company->id, [
                'name' => $data['name'],
                'email' => $data['email'],
                'password' => $data['password'],
                'role' => 'owner',
            ]);

            $owner->forceFill(['last_login_at' => now()])->save();

            AuditLog::record(
                action: 'company.onboarded',
                entityType: Company::class,
                entityId: $company->id,
                companyId: $company->id,
                after: [
                    'name' => $company->name,
                    'national_id' => $company->national_id,
                    'registration_no' => $company->registration_no,
                    'owner_user_id' => $owner->id,
                    'default_branch' => $branch->only(['name', 'code']),
                    'default_department' => ['name' => $department->name],
                ],
            );

            return [
                'company' => $company,
                'branch' => $branch,
                'department' => $department,
                'owner' => $owner,
            ];
        });
    }

    private function lockCompany(int $companyId): Company
    {
        return Company::query()->whereKey($companyId)->lockForUpdate()->firstOrFail();
    }

    private function departmentNameTaken(int $companyId, string $name, ?int $parentId, ?int $ignoreId): bool
    {
        return Department::query()
            ->where('company_id', $companyId)
            ->where('name', $name)
            ->when(
                $parentId === null,
                fn ($query) => $query->whereNull('parent_id'),
                fn ($query) => $query->where('parent_id', $parentId),
            )
            ->when($ignoreId !== null, fn ($query) => $query->whereKeyNot($ignoreId))
            ->exists();
    }

    private function assertValidParent(int $companyId, ?int $parentId, ?int $ignoreDepartmentId): void
    {
        if ($parentId === null) {
            return;
        }

        if ($ignoreDepartmentId !== null && $parentId === $ignoreDepartmentId) {
            throw ValidationException::withMessages([
                'parent_id' => 'واحد نمی‌تواند والد خودش باشد.',
            ]);
        }

        $parent = Department::query()
            ->where('company_id', $companyId)
            ->whereKey($parentId)
            ->first();

        if ($parent === null) {
            throw ValidationException::withMessages([
                'parent_id' => 'واحد والد انتخاب‌شده متعلق به این شرکت نیست.',
            ]);
        }

        $visited = [];
        $cursor = $parent;

        while ($cursor !== null) {
            if (isset($visited[$cursor->id])) {
                break;
            }
            $visited[$cursor->id] = true;

            if ($ignoreDepartmentId !== null && (int) $cursor->id === $ignoreDepartmentId) {
                throw ValidationException::withMessages([
                    'parent_id' => 'واحد والد نمی‌تواند یکی از زیرمجموعه‌های همین واحد باشد.',
                ]);
            }

            $cursor = $cursor->parent_id === null
                ? null
                : Department::query()
                    ->where('company_id', $companyId)
                    ->whereKey($cursor->parent_id)
                    ->first();
        }
    }

    private function unitCount(int $companyId): int
    {
        return Branch::query()->where('company_id', $companyId)->count()
            + Department::query()->where('company_id', $companyId)->count();
    }

    private function normalizeNullableInt(mixed $value): ?int
    {
        if ($value === null || $value === '') {
            return null;
        }

        return (int) $value;
    }
}
