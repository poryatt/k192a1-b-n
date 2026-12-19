<?php

namespace App\Http\Controllers\Organization;

use App\Http\Controllers\Controller;
use App\Http\Requests\Organization\StoreBranchRequest;
use App\Http\Requests\Organization\StoreDepartmentRequest;
use App\Http\Requests\Organization\StorePositionRequest;
use App\Http\Requests\Organization\UpdateBranchRequest;
use App\Http\Requests\Organization\UpdateDepartmentRequest;
use App\Http\Requests\Organization\UpdatePositionRequest;
use App\Models\Branch;
use App\Models\Department;
use App\Models\Position;
use App\Services\Organization\OrganizationService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class OrganizationController extends Controller
{
    public function __construct(private readonly OrganizationService $organizationService) {}

    public function index(Request $request): View
    {
        abort_unless($request->user()->can('organization.view'), 403);

        return view('organization.index', [
            'branches' => Branch::orderBy('name')->get(),
            'departments' => Department::with('branch')->orderBy('name')->get(),
            'positions' => Position::orderBy('title')->get(),
        ]);
    }

    public function storeBranch(StoreBranchRequest $request): RedirectResponse
    {
        $this->organizationService->createBranch($request->user()->company_id, $request->validated());

        return back()->with('status', 'شعبه ایجاد شد.');
    }

    public function updateBranch(UpdateBranchRequest $request, Branch $branch): RedirectResponse
    {
        $this->organizationService->updateBranch($request->user()->company_id, $branch, $request->validated());

        return back()->with('status', 'شعبه به‌روزرسانی شد.');
    }

    public function storeDepartment(StoreDepartmentRequest $request): RedirectResponse
    {
        $this->organizationService->createDepartment($request->user()->company_id, $request->validated());

        return back()->with('status', 'واحد سازمانی ایجاد شد.');
    }

    public function updateDepartment(UpdateDepartmentRequest $request, Department $department): RedirectResponse
    {
        $this->organizationService->updateDepartment($request->user()->company_id, $department, $request->validated());

        return back()->with('status', 'واحد سازمانی به‌روزرسانی شد.');
    }

    public function storePosition(StorePositionRequest $request): RedirectResponse
    {
        $this->organizationService->createPosition($request->user()->company_id, $request->validated());

        return back()->with('status', 'عنوان شغلی ایجاد شد.');
    }

    public function updatePosition(UpdatePositionRequest $request, Position $position): RedirectResponse
    {
        $this->organizationService->updatePosition($request->user()->company_id, $position, $request->validated());

        return back()->with('status', 'عنوان شغلی به‌روزرسانی شد.');
    }

    public function destroyBranch(Request $request, Branch $branch): RedirectResponse
    {
        abort_unless($request->user()->can('organization.manage'), 403);

        $error = $this->organizationService->deleteBranch($request->user()->company_id, $branch);

        if ($error !== null) {
            return back()->withErrors(['organization' => $error]);
        }

        return back()->with('status', 'شعبه حذف شد.');
    }

    public function destroyDepartment(Request $request, Department $department): RedirectResponse
    {
        abort_unless($request->user()->can('organization.manage'), 403);

        $error = $this->organizationService->deleteDepartment($request->user()->company_id, $department);

        if ($error !== null) {
            return back()->withErrors(['organization' => $error]);
        }

        return back()->with('status', 'واحد سازمانی حذف شد.');
    }

    public function destroyPosition(Request $request, Position $position): RedirectResponse
    {
        abort_unless($request->user()->can('organization.manage'), 403);

        $error = $this->organizationService->deletePosition($request->user()->company_id, $position);

        if ($error !== null) {
            return back()->withErrors(['organization' => $error]);
        }

        return back()->with('status', 'عنوان شغلی حذف شد.');
    }
}
