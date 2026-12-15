<?php

namespace App\Http\Controllers\Organization;

use App\Http\Controllers\Controller;
use App\Models\AuditLog;
use App\Models\Branch;
use App\Models\Department;
use App\Models\Position;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

class OrganizationController extends Controller
{
    public function index(Request $request): View
    {
        abort_unless($request->user()->can('organization.view'), 403);

        return view('organization.index', [
            'branches' => Branch::orderBy('name')->get(),
            'departments' => Department::with('branch')->orderBy('name')->get(),
            'positions' => Position::orderBy('title')->get(),
        ]);
    }

    public function storeBranch(Request $request): RedirectResponse
    {
        abort_unless($request->user()->can('organization.manage'), 403);
        $companyId = $request->user()->company_id;

        $data = $request->validate([
            'name' => ['required', 'string', 'max:150'],
            'code' => [
                'required', 'string', 'max:30',
                Rule::unique('branches', 'code')->where('company_id', $companyId),
            ],
            'insurance_no' => ['nullable', 'string', 'max:30'],
            'address' => ['nullable', 'string', 'max:255'],
        ]);

        $branch = Branch::create($data);
        AuditLog::record('branch.created', Branch::class, $branch->id, $companyId, after: $branch->only(['name', 'code']));

        return back()->with('status', 'شعبه ایجاد شد.');
    }

    public function updateBranch(Request $request, Branch $branch): RedirectResponse
    {
        abort_unless($request->user()->can('organization.manage'), 403);
        $companyId = $request->user()->company_id;

        $data = $request->validate([
            'name' => ['required', 'string', 'max:150'],
            'code' => [
                'required', 'string', 'max:30',
                Rule::unique('branches', 'code')->where('company_id', $companyId)->ignore($branch->id),
            ],
            'insurance_no' => ['nullable', 'string', 'max:30'],
            'address' => ['nullable', 'string', 'max:255'],
        ]);

        $before = $branch->only(['name', 'code', 'insurance_no', 'address']);
        $branch->update($data);
        AuditLog::record('branch.updated', Branch::class, $branch->id, $companyId, $before, $branch->only(['name', 'code', 'insurance_no', 'address']));

        return back()->with('status', 'شعبه به‌روزرسانی شد.');
    }

    public function storeDepartment(Request $request): RedirectResponse
    {
        abort_unless($request->user()->can('organization.manage'), 403);
        $companyId = $request->user()->company_id;

        $data = $request->validate([
            'name' => [
                'required', 'string', 'max:150',
                Rule::unique('departments', 'name')
                    ->where('company_id', $companyId)
                    ->whereNull('parent_id'),
            ],
            'branch_id' => ['nullable', Rule::exists('branches', 'id')->where('company_id', $companyId)],
        ]);

        $department = Department::create($data);
        AuditLog::record('department.created', Department::class, $department->id, $companyId, after: $department->only(['name', 'branch_id']));

        return back()->with('status', 'واحد سازمانی ایجاد شد.');
    }

    public function updateDepartment(Request $request, Department $department): RedirectResponse
    {
        abort_unless($request->user()->can('organization.manage'), 403);
        $companyId = $request->user()->company_id;

        $data = $request->validate([
            'name' => [
                'required', 'string', 'max:150',
                Rule::unique('departments', 'name')
                    ->where('company_id', $companyId)
                    ->whereNull('parent_id')
                    ->ignore($department->id),
            ],
            'branch_id' => ['nullable', Rule::exists('branches', 'id')->where('company_id', $companyId)],
        ]);

        $before = $department->only(['name', 'branch_id']);
        $department->update($data);
        AuditLog::record('department.updated', Department::class, $department->id, $companyId, $before, $department->only(['name', 'branch_id']));

        return back()->with('status', 'واحد سازمانی به‌روزرسانی شد.');
    }

    public function storePosition(Request $request): RedirectResponse
    {
        abort_unless($request->user()->can('organization.manage'), 403);
        $companyId = $request->user()->company_id;

        $data = $request->validate([
            'title' => ['required', 'string', 'max:150'],
            'code' => [
                'required', 'string', 'max:30',
                Rule::unique('positions', 'code')->where('company_id', $companyId),
            ],
        ]);

        $position = Position::create($data);
        AuditLog::record('position.created', Position::class, $position->id, $companyId, after: $position->only(['title', 'code']));

        return back()->with('status', 'عنوان شغلی ایجاد شد.');
    }

    public function updatePosition(Request $request, Position $position): RedirectResponse
    {
        abort_unless($request->user()->can('organization.manage'), 403);
        $companyId = $request->user()->company_id;

        $data = $request->validate([
            'title' => ['required', 'string', 'max:150'],
            'code' => [
                'required', 'string', 'max:30',
                Rule::unique('positions', 'code')->where('company_id', $companyId)->ignore($position->id),
            ],
        ]);

        $before = $position->only(['title', 'code']);
        $position->update($data);
        AuditLog::record('position.updated', Position::class, $position->id, $companyId, $before, $position->only(['title', 'code']));

        return back()->with('status', 'عنوان شغلی به‌روزرسانی شد.');
    }

    public function destroyBranch(Request $request, Branch $branch): RedirectResponse
    {
        abort_unless($request->user()->can('organization.manage'), 403);
        $companyId = $request->user()->company_id;

        if ($branch->employees()->exists() || $branch->departments()->exists()) {
            return back()->withErrors([
                'organization' => 'این شعبه دارای کارمند یا واحد سازمانی است و حذف نمی‌شود؛ ابتدا وابستگی‌ها را جابه‌جا یا حذف کنید.',
            ]);
        }

        $before = $branch->only(['name', 'code', 'insurance_no', 'address']);

        DB::transaction(function () use ($branch, $companyId, $before): void {
            AuditLog::record('branch.deleted', Branch::class, $branch->id, $companyId, before: $before);
            $branch->delete();
        });

        return back()->with('status', 'شعبه حذف شد.');
    }

    public function destroyDepartment(Request $request, Department $department): RedirectResponse
    {
        abort_unless($request->user()->can('organization.manage'), 403);
        $companyId = $request->user()->company_id;

        if ($department->employees()->exists() || $department->children()->exists()) {
            return back()->withErrors([
                'organization' => 'این واحد سازمانی دارای کارمند یا واحد زیرمجموعه است و حذف نمی‌شود؛ ابتدا وابستگی‌ها را جابه‌جا یا حذف کنید.',
            ]);
        }

        $before = $department->only(['name', 'branch_id', 'parent_id']);

        DB::transaction(function () use ($department, $companyId, $before): void {
            AuditLog::record('department.deleted', Department::class, $department->id, $companyId, before: $before);
            $department->delete();
        });

        return back()->with('status', 'واحد سازمانی حذف شد.');
    }

    public function destroyPosition(Request $request, Position $position): RedirectResponse
    {
        abort_unless($request->user()->can('organization.manage'), 403);
        $companyId = $request->user()->company_id;

        if ($position->employees()->exists()) {
            return back()->withErrors([
                'organization' => 'این عنوان شغلی دارای کارمند است و حذف نمی‌شود؛ ابتدا کارکنان را به عنوان دیگری منتقل کنید.',
            ]);
        }

        $before = $position->only(['title', 'code']);

        DB::transaction(function () use ($position, $companyId, $before): void {
            AuditLog::record('position.deleted', Position::class, $position->id, $companyId, before: $before);
            $position->delete();
        });

        return back()->with('status', 'عنوان شغلی حذف شد.');
    }
}
