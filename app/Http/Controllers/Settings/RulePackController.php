<?php

namespace App\Http\Controllers\Settings;

use App\Http\Controllers\Controller;
use App\Http\Requests\Settings\StoreRulePackRequest;
use App\Models\RulePack;
use App\Services\Rules\RulePackRegistry;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class RulePackController extends Controller
{
    public function __construct(private readonly RulePackRegistry $registry) {}

    public function index(Request $request): View
    {
        $this->authorize('viewAny', RulePack::class);

        $companyId = (int) $request->user()->company_id;

        return view('settings.rule-packs.index', [
            'rulePacks' => RulePack::query()
                ->visibleTo($companyId)
                ->withCount('values')
                ->orderByDesc('effective_from')
                ->orderBy('code')
                ->orderBy('id')
                ->get(),
        ]);
    }

    public function create(): View
    {
        $this->authorize('create', RulePack::class);

        return view('settings.rule-packs.form', [
            'rulePack' => new RulePack(['is_synthetic' => true]),
        ]);
    }

    public function store(StoreRulePackRequest $request): RedirectResponse
    {
        $this->authorize('create', RulePack::class);

        $data = $request->validated();
        $values = $data['values'] ?? [];
        unset($data['values']);

        $this->registry->create(array_merge($data, [
            'company_id' => $request->user()->company_id,
        ]), $values);

        return redirect()
            ->route('settings.rule-packs.index')
            ->with('status', 'پیش‌نویس بستهٔ قواعد ثبت شد.');
    }

    public function edit(RulePack $rulePack): View
    {
        $this->authorize('update', $rulePack);

        $rulePack->load('values');

        return view('settings.rule-packs.form', [
            'rulePack' => $rulePack,
        ]);
    }

    public function update(StoreRulePackRequest $request, RulePack $rulePack): RedirectResponse
    {
        $this->authorize('update', $rulePack);

        $data = $request->validated();
        $values = $data['values'] ?? [];
        unset($data['values']);

        $this->registry->update($rulePack, $data, $values);

        return redirect()
            ->route('settings.rule-packs.index')
            ->with('status', 'پیش‌نویس بستهٔ قواعد به‌روزرسانی شد.');
    }

    public function destroy(RulePack $rulePack): RedirectResponse
    {
        $this->authorize('delete', $rulePack);

        $this->registry->deleteDraft($rulePack);

        return redirect()
            ->route('settings.rule-packs.index')
            ->with('status', 'پیش‌نویس بستهٔ قواعد حذف شد.');
    }

    public function approve(Request $request, RulePack $rulePack): RedirectResponse
    {
        $this->authorize('approve', $rulePack);

        $this->registry->approve($rulePack, $request->user());

        return redirect()
            ->route('settings.rule-packs.index')
            ->with('status', 'بستهٔ قواعد تأیید شد.');
    }
}
