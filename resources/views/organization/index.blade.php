@extends('layouts.app')

@section('title', 'سازمان — کابین حقوق و بیمه ۱۴۰۵')

@section('content')
{{-- Panel state is defined before Alpine initialises; focus waits one frame so the
     freshly shown panel is focusable. This replaces <details>/:target editors. --}}
@push('scripts')
    <script>
        window.orgSection = function (add, edit) {
            return {
                add: add,
                edit: edit,
                focusFirst: function (panel) {
                    if (!panel) return;
                    var tries = 0;
                    var attempt = function () {
                        var field = panel.querySelector('input:not([type=hidden]), select');
                        if (field) {
                            field.focus();
                            if (document.activeElement === field) return;
                        }
                        if (tries++ < 6) requestAnimationFrame(attempt);
                    };
                    requestAnimationFrame(attempt);
                },
                openAdd: function () {
                    this.add = true;
                    this.focusFirst(this.$refs.addPanel);
                },
                closeAdd: function () {
                    var self = this;
                    self.add = false;
                    self.$nextTick(function () {
                        if (self.$refs.addTrigger) self.$refs.addTrigger.focus();
                    });
                },
                toggleEdit: function (id) {
                    this.edit = this.edit === id ? null : id;
                    if (this.edit === id) this.focusFirst(this.$refs['editor-' + id]);
                },
                closeEdit: function (id) {
                    var self = this;
                    self.edit = null;
                    self.$nextTick(function () {
                        var trigger = self.$refs['trigger-' + id];
                        if (trigger) trigger.focus();
                    });
                }
            };
        };
    </script>
@endpush

    @php
        $canManage = auth()->user()->can('organization.manage');
        $activeForm = old('_form');
        $activeSection = match (true) {
            str_starts_with((string) $activeForm, 'branch.') => 'branches',
            str_starts_with((string) $activeForm, 'department.') => 'departments',
            str_starts_with((string) $activeForm, 'position.') => 'positions',
            default => null,
        };
        $isBranchCreate = $activeForm === 'branch.create';
        $isDepartmentCreate = $activeForm === 'department.create';
        $isPositionCreate = $activeForm === 'position.create';
        $openBranchEdit = $branches->first(fn ($branch) => $activeForm === 'branch.update.'.$branch->id)?->id;
        $openDepartmentEdit = $departments->first(fn ($department) => $activeForm === 'department.update.'.$department->id)?->id;
        $openPositionEdit = $positions->first(fn ($position) => $activeForm === 'position.update.'.$position->id)?->id;
    @endphp

    <div class="page-header">
        <div class="page-header__text">
            <h1>ساختار سازمانی</h1>
            <p class="page-header__description">
                شعبه‌ها، واحدها و عناوین شغلی این شرکت. همهٔ رکوردها فقط به همین شرکت تعلق دارند.
            </p>
        </div>
    </div>

    @include('partials.errors', [
        'summaryNote' => $activeSection ? 'فرم فعال به‌صورت خودکار باز شده است.' : null,
    ])

    <div class="stack">
        {{-- Branches --}}
        <section
            class="card"
            id="branches"
            aria-labelledby="branches-title"
            x-data="orgSection(@js($isBranchCreate), @js($openBranchEdit))"
        >
            <div class="card__header">
                <h2 class="card__title" id="branches-title">
                    <x-icon name="building" :size="18" />
                    شعبه‌ها
                    <span class="count-pill"><x-fa-num :value="$branches->count()" /></span>
                </h2>
                @if ($canManage)
                    <button
                        type="button"
                        class="btn btn--secondary btn--sm"
                        x-ref="addTrigger"
                        @click="openAdd()"
                        :aria-expanded="add ? 'true' : 'false'"
                        aria-controls="branch-add-panel"
                    >
                        <x-icon name="plus" :size="16" />
                        افزودن شعبه
                    </button>
                @endif
            </div>

            @if ($canManage)
                <div
                    class="inline-add"
                    id="branch-add-panel"
                    x-show="add"
                    x-cloak
                    x-transition:enter="motion-pop-enter"
                    x-transition:enter-start="motion-pop-enter-start"
                    x-transition:enter-end="motion-pop-enter-end"
                    x-transition:leave="motion-pop-leave"
                    x-transition:leave-start="motion-pop-leave-start"
                    x-transition:leave-end="motion-pop-leave-end"
                    x-ref="addPanel"
                    @keydown.escape.stop="closeAdd()"
                >
                    <div class="inline-add__body">
                        <form method="POST" action="{{ route('organization.branches.store') }}" class="form form--compact">
                            @csrf
                            <input type="hidden" name="_form" value="branch.create">
                            <div class="form-grid form-grid--2">
                                <div class="field">
                                    <label class="field__label" for="new-branch-name">نام شعبه <span class="required-mark" aria-hidden="true">*</span></label>
                                    <input
                                        id="new-branch-name"
                                        name="name"
                                        class="input @class(['is-invalid' => $isBranchCreate && $errors->has('name')])"
                                        value="{{ $isBranchCreate ? old('name') : '' }}"
                                        required
                                        @if ($isBranchCreate && $errors->has('name')) aria-invalid="true" aria-describedby="new-branch-name-error" @endif
                                    >
                                    @if ($isBranchCreate && $errors->has('name'))
                                        <p class="field__error" id="new-branch-name-error"><x-icon name="alert" :size="14" /><span>{{ $errors->first('name') }}</span></p>
                                    @endif
                                </div>
                                <div class="field">
                                    <label class="field__label" for="new-branch-code">کد <span class="required-mark" aria-hidden="true">*</span></label>
                                    <input
                                        id="new-branch-code"
                                        name="code"
                                        class="input ltr @class(['is-invalid' => $isBranchCreate && $errors->has('code')])"
                                        value="{{ $isBranchCreate ? old('code') : '' }}"
                                        required
                                        @if ($isBranchCreate && $errors->has('code')) aria-invalid="true" aria-describedby="new-branch-code-error" @endif
                                    >
                                    @if ($isBranchCreate && $errors->has('code'))
                                        <p class="field__error" id="new-branch-code-error"><x-icon name="alert" :size="14" /><span>{{ $errors->first('code') }}</span></p>
                                    @endif
                                </div>
                                <div class="field">
                                    <label class="field__label" for="new-branch-ins">شمارهٔ بیمه</label>
                                    <input
                                        id="new-branch-ins"
                                        name="insurance_no"
                                        class="input ltr @class(['is-invalid' => $isBranchCreate && $errors->has('insurance_no')])"
                                        value="{{ $isBranchCreate ? old('insurance_no') : '' }}"
                                    >
                                    @if ($isBranchCreate && $errors->has('insurance_no'))
                                        <p class="field__error"><x-icon name="alert" :size="14" /><span>{{ $errors->first('insurance_no') }}</span></p>
                                    @endif
                                </div>
                                <div class="field">
                                    <label class="field__label" for="new-branch-address">نشانی</label>
                                    <input
                                        id="new-branch-address"
                                        name="address"
                                        class="input @class(['is-invalid' => $isBranchCreate && $errors->has('address')])"
                                        value="{{ $isBranchCreate ? old('address') : '' }}"
                                    >
                                    @if ($isBranchCreate && $errors->has('address'))
                                        <p class="field__error"><x-icon name="alert" :size="14" /><span>{{ $errors->first('address') }}</span></p>
                                    @endif
                                </div>
                            </div>
                            <div class="form-actions">
                                <button type="submit" class="btn btn--primary" data-busy-label="در حال ایجاد…">ایجاد شعبه</button>
                                <button type="button" class="btn btn--ghost" @click="closeAdd()">انصراف</button>
                            </div>
                        </form>
                    </div>
                </div>
            @endif

            <div class="card__body card__body--flush">
                @if ($branches->isEmpty())
                    <div class="empty-state empty-state--flush">
                        <span class="empty-state__icon"><x-icon name="building" :size="22" /></span>
                        <h3>هنوز شعبه‌ای ثبت نشده است</h3>
                        <p>هر شرکت حداقل یک شعبه دارد؛ نام و کد شعبه را ثبت کنید.</p>
                        @if ($canManage)
                            <div class="empty-state__actions">
                                <button type="button" class="btn btn--secondary" @click="openAdd()">افزودن شعبه</button>
                            </div>
                        @endif
                    </div>
                @else
                    <div class="table-wrap">
                        <table class="data-table" role="table">
                            <caption class="visually-hidden">شعبه‌های شرکت</caption>
                            <thead>
                                <tr role="row">
                                    <th scope="col" role="columnheader">نام</th>
                                    <th scope="col" role="columnheader">کد</th>
                                    <th scope="col" role="columnheader">شمارهٔ بیمه</th>
                                    <th scope="col" role="columnheader">نشانی</th>
                                    @if ($canManage)<th scope="col" role="columnheader">عملیات</th>@endif
                                </tr>
                            </thead>
                            <tbody>
                                @foreach ($branches as $branch)
                                    @php($isBranchUpdate = $activeForm === 'branch.update.'.$branch->id)
                                    <tr role="row">
                                        <td role="cell"><span class="cell-label">نام</span><span>{{ $branch->name }}</span></td>
                                        <td role="cell"><span class="cell-label">کد</span><span class="ltr">{{ $branch->code }}</span></td>
                                        <td role="cell"><span class="cell-label">شمارهٔ بیمه</span><span class="ltr">{{ $branch->insurance_no ?? '—' }}</span></td>
                                        <td role="cell"><span class="cell-label">نشانی</span><span>{{ $branch->address ?? '—' }}</span></td>
                                        @if ($canManage)
                                            <td role="cell" class="table-actions-cell">
                                                <span class="cell-label">عملیات</span>
                                                <span class="table-actions">
                                                    <button
                                                        type="button"
                                                        class="text-link"
                                                        x-ref="trigger-{{ $branch->id }}"
                                                        @click="toggleEdit({{ $branch->id }})"
                                                        :aria-expanded="edit === {{ $branch->id }} ? 'true' : 'false'"
                                                        aria-controls="branch-editor-{{ $branch->id }}"
                                                    >ویرایش</button>
                                                    <form
                                                        method="POST"
                                                        action="{{ route('organization.branches.destroy', $branch) }}"
                                                        onsubmit="return confirm('این شعبه حذف شود؟ اگر کارمند یا واحد سازمانی داشته باشد حذف نمی‌شود.');"
                                                    >
                                                        @csrf
                                                        @method('DELETE')
                                                        <button type="submit" class="text-link text-link--danger">حذف</button>
                                                    </form>
                                                </span>
                                            </td>
                                        @endif
                                    </tr>
                                    @if ($canManage)
                                        <tr
                                            x-show="edit === {{ $branch->id }}"
                                            x-cloak
                                            x-transition:enter="motion-fade-enter"
                                            x-transition:enter-start="motion-fade-enter-start"
                                            x-transition:enter-end="motion-fade-enter-end"
                                            x-transition:leave="motion-fade-leave"
                                            x-transition:leave-start="motion-fade-leave-start"
                                            x-transition:leave-end="motion-fade-leave-end"
                                            id="branch-editor-{{ $branch->id }}"
                                            role="row"
                                        >
                                            <td colspan="5" role="cell">
                                                <div
                                                    class="record-editor"
                                                    tabindex="-1"
                                                    x-ref="editor-{{ $branch->id }}"
                                                    @keydown.escape.stop="closeEdit({{ $branch->id }})"
                                                >
                                                    <div class="record-editor__head">
                                                        <h3 class="record-editor__title">ویرایش شعبه {{ $branch->name }}</h3>
                                                        <button
                                                            type="button"
                                                            class="text-link"
                                                            @click="edit = null; $nextTick(() => $refs['trigger-{{ $branch->id }}']?.focus())"
                                                        >بستن</button>
                                                    </div>
                                                    <form method="POST" action="{{ route('organization.branches.update', $branch) }}" class="form form--compact">
                                                        @csrf
                                                        @method('PUT')
                                                        <input type="hidden" name="_form" value="branch.update.{{ $branch->id }}">
                                                        <div class="form-grid form-grid--2">
                                                            <div class="field">
                                                                <label class="field__label" for="branch-name-{{ $branch->id }}">نام</label>
                                                                <input
                                                                    id="branch-name-{{ $branch->id }}"
                                                                    name="name"
                                                                    class="input @class(['is-invalid' => $isBranchUpdate && $errors->has('name')])"
                                                                    value="{{ $isBranchUpdate ? old('name', $branch->name) : $branch->name }}"
                                                                    required
                                                                >
                                                                @if ($isBranchUpdate && $errors->has('name'))
                                                                    <p class="field__error">{{ $errors->first('name') }}</p>
                                                                @endif
                                                            </div>
                                                            <div class="field">
                                                                <label class="field__label" for="branch-code-{{ $branch->id }}">کد</label>
                                                                <input
                                                                    id="branch-code-{{ $branch->id }}"
                                                                    name="code"
                                                                    class="input ltr @class(['is-invalid' => $isBranchUpdate && $errors->has('code')])"
                                                                    value="{{ $isBranchUpdate ? old('code', $branch->code) : $branch->code }}"
                                                                    required
                                                                >
                                                                @if ($isBranchUpdate && $errors->has('code'))
                                                                    <p class="field__error">{{ $errors->first('code') }}</p>
                                                                @endif
                                                            </div>
                                                            <div class="field">
                                                                <label class="field__label" for="branch-ins-{{ $branch->id }}">شمارهٔ بیمه</label>
                                                                <input
                                                                    id="branch-ins-{{ $branch->id }}"
                                                                    name="insurance_no"
                                                                    class="input ltr"
                                                                    value="{{ $isBranchUpdate ? old('insurance_no', $branch->insurance_no) : $branch->insurance_no }}"
                                                                >
                                                            </div>
                                                            <div class="field">
                                                                <label class="field__label" for="branch-address-{{ $branch->id }}">نشانی</label>
                                                                <input
                                                                    id="branch-address-{{ $branch->id }}"
                                                                    name="address"
                                                                    class="input"
                                                                    value="{{ $isBranchUpdate ? old('address', $branch->address) : $branch->address }}"
                                                                >
                                                            </div>
                                                        </div>
                                                        <div class="form-actions">
                                                            <button type="submit" class="btn btn--primary btn--sm" data-busy-label="در حال ذخیره…">ذخیره</button>
                                                        </div>
                                                    </form>
                                                </div>
                                            </td>
                                        </tr>
                                    @endif
                                @endforeach
                            </tbody>
                        </table>
                    </div>
                @endif
            </div>
        </section>

        {{-- Departments --}}
        <section
            class="card"
            id="departments"
            aria-labelledby="departments-title"
            x-data="orgSection(@js($isDepartmentCreate), @js($openDepartmentEdit))"
        >
            <div class="card__header">
                <h2 class="card__title" id="departments-title">
                    <x-icon name="briefcase" :size="18" />
                    واحدهای سازمانی
                    <span class="count-pill"><x-fa-num :value="$departments->count()" /></span>
                </h2>
                @if ($canManage)
                    <button
                        type="button"
                        class="btn btn--secondary btn--sm"
                        x-ref="addTrigger"
                        @click="openAdd()"
                        :aria-expanded="add ? 'true' : 'false'"
                        aria-controls="department-add-panel"
                    >
                        <x-icon name="plus" :size="16" />
                        افزودن واحد
                    </button>
                @endif
            </div>

            @if ($canManage)
                <div
                    class="inline-add"
                    id="department-add-panel"
                    x-show="add"
                    x-cloak
                    x-transition:enter="motion-pop-enter"
                    x-transition:enter-start="motion-pop-enter-start"
                    x-transition:enter-end="motion-pop-enter-end"
                    x-transition:leave="motion-pop-leave"
                    x-transition:leave-start="motion-pop-leave-start"
                    x-transition:leave-end="motion-pop-leave-end"
                    x-ref="addPanel"
                    @keydown.escape.stop="closeAdd()"
                >
                    <div class="inline-add__body">
                        <form method="POST" action="{{ route('organization.departments.store') }}" class="form form--compact">
                            @csrf
                            <input type="hidden" name="_form" value="department.create">
                            <div class="form-grid form-grid--2">
                                <div class="field">
                                    <label class="field__label" for="new-dept-name">نام واحد <span class="required-mark" aria-hidden="true">*</span></label>
                                    <input
                                        id="new-dept-name"
                                        name="name"
                                        class="input @class(['is-invalid' => $isDepartmentCreate && $errors->has('name')])"
                                        value="{{ $isDepartmentCreate ? old('name') : '' }}"
                                        required
                                    >
                                    @if ($isDepartmentCreate && $errors->has('name'))
                                        <p class="field__error">{{ $errors->first('name') }}</p>
                                    @endif
                                </div>
                                <div class="field">
                                    <label class="field__label" for="new-dept-branch">شعبه</label>
                                    <select id="new-dept-branch" name="branch_id" class="select">
                                        <option value="">بدون شعبه</option>
                                        @foreach ($branches as $branch)
                                            <option value="{{ $branch->id }}" @selected($isDepartmentCreate && (string) old('branch_id') === (string) $branch->id)>{{ $branch->name }}</option>
                                        @endforeach
                                    </select>
                                    @if ($isDepartmentCreate && $errors->has('branch_id'))
                                        <p class="field__error">{{ $errors->first('branch_id') }}</p>
                                    @endif
                                </div>
                                <div class="field">
                                    <label class="field__label" for="new-dept-parent">واحد والد</label>
                                    <select id="new-dept-parent" name="parent_id" class="select @class(['is-invalid' => $isDepartmentCreate && $errors->has('parent_id')])">
                                        <option value="">بدون واحد والد</option>
                                        @foreach ($departments as $parent)
                                            <option value="{{ $parent->id }}" @selected($isDepartmentCreate && (string) old('parent_id') === (string) $parent->id)>{{ $parent->name }}</option>
                                        @endforeach
                                    </select>
                                    @if ($isDepartmentCreate && $errors->has('parent_id'))
                                        <p class="field__error">{{ $errors->first('parent_id') }}</p>
                                    @endif
                                </div>
                            </div>
                            <div class="form-actions">
                                <button type="submit" class="btn btn--primary" data-busy-label="در حال ایجاد…">ایجاد واحد</button>
                                <button type="button" class="btn btn--ghost" @click="closeAdd()">انصراف</button>
                            </div>
                        </form>
                    </div>
                </div>
            @endif

            <div class="card__body card__body--flush">
                @if ($departments->isEmpty())
                    <div class="empty-state empty-state--flush">
                        <span class="empty-state__icon"><x-icon name="briefcase" :size="22" /></span>
                        <h3>هنوز واحد سازمانی ثبت نشده است</h3>
                        <p>واحدها برای گروه‌بندی کارمندان و گزارش‌های بعدی لازم‌اند.</p>
                        @if ($canManage)
                            <div class="empty-state__actions">
                                <button type="button" class="btn btn--secondary" @click="openAdd()">افزودن واحد</button>
                            </div>
                        @endif
                    </div>
                @else
                    <div class="table-wrap">
                        <table class="data-table" role="table">
                            <caption class="visually-hidden">واحدهای سازمانی شرکت</caption>
                            <thead>
                                <tr role="row">
                                    <th scope="col" role="columnheader">نام</th>
                                    <th scope="col" role="columnheader">شعبه</th>
                                    <th scope="col" role="columnheader">واحد والد</th>
                                    @if ($canManage)<th scope="col" role="columnheader">عملیات</th>@endif
                                </tr>
                            </thead>
                            <tbody>
                                @foreach ($departments as $department)
                                    @php($isDepartmentUpdate = $activeForm === 'department.update.'.$department->id)
                                    <tr role="row">
                                        <td role="cell"><span class="cell-label">نام</span><span>{{ $department->name }}</span></td>
                                        <td role="cell"><span class="cell-label">شعبه</span><span>{{ $department->branch?->name ?? '—' }}</span></td>
                                        <td role="cell"><span class="cell-label">واحد والد</span><span>{{ $departments->firstWhere('id', $department->parent_id)?->name ?? '—' }}</span></td>
                                        @if ($canManage)
                                            <td role="cell" class="table-actions-cell">
                                                <span class="cell-label">عملیات</span>
                                                <span class="table-actions">
                                                    <button
                                                        type="button"
                                                        class="text-link"
                                                        x-ref="trigger-{{ $department->id }}"
                                                        @click="toggleEdit({{ $department->id }})"
                                                        :aria-expanded="edit === {{ $department->id }} ? 'true' : 'false'"
                                                        aria-controls="department-editor-{{ $department->id }}"
                                                    >ویرایش</button>
                                                    <form
                                                        method="POST"
                                                        action="{{ route('organization.departments.destroy', $department) }}"
                                                        onsubmit="return confirm('این واحد سازمانی حذف شود؟ اگر کارمند یا واحد زیرمجموعه داشته باشد حذف نمی‌شود.');"
                                                    >
                                                        @csrf
                                                        @method('DELETE')
                                                        <button type="submit" class="text-link text-link--danger">حذف</button>
                                                    </form>
                                                </span>
                                            </td>
                                        @endif
                                    </tr>
                                    @if ($canManage)
                                        <tr
                                            x-show="edit === {{ $department->id }}"
                                            x-cloak
                                            x-transition:enter="motion-fade-enter"
                                            x-transition:enter-start="motion-fade-enter-start"
                                            x-transition:enter-end="motion-fade-enter-end"
                                            x-transition:leave="motion-fade-leave"
                                            x-transition:leave-start="motion-fade-leave-start"
                                            x-transition:leave-end="motion-fade-leave-end"
                                            id="department-editor-{{ $department->id }}"
                                            role="row"
                                        >
                                            <td colspan="4" role="cell">
                                                <div
                                                    class="record-editor"
                                                    tabindex="-1"
                                                    x-ref="editor-{{ $department->id }}"
                                                    @keydown.escape.stop="closeEdit({{ $department->id }})"
                                                >
                                                    <div class="record-editor__head">
                                                        <h3 class="record-editor__title">ویرایش واحد {{ $department->name }}</h3>
                                                        <button type="button" class="text-link" @click="closeEdit({{ $department->id }})">بستن</button>
                                                    </div>
                                                    <form method="POST" action="{{ route('organization.departments.update', $department) }}" class="form form--compact">
                                                        @csrf
                                                        @method('PUT')
                                                        <input type="hidden" name="_form" value="department.update.{{ $department->id }}">
                                                        <div class="form-grid form-grid--2">
                                                            <div class="field">
                                                                <label class="field__label" for="dept-name-{{ $department->id }}">نام</label>
                                                                <input
                                                                    id="dept-name-{{ $department->id }}"
                                                                    name="name"
                                                                    class="input @class(['is-invalid' => $isDepartmentUpdate && $errors->has('name')])"
                                                                    value="{{ $isDepartmentUpdate ? old('name', $department->name) : $department->name }}"
                                                                    required
                                                                >
                                                                @if ($isDepartmentUpdate && $errors->has('name'))
                                                                    <p class="field__error">{{ $errors->first('name') }}</p>
                                                                @endif
                                                            </div>
                                                            <div class="field">
                                                                <label class="field__label" for="dept-branch-{{ $department->id }}">شعبه</label>
                                                                <select id="dept-branch-{{ $department->id }}" name="branch_id" class="select">
                                                                    <option value="">بدون شعبه</option>
                                                                    @foreach ($branches as $branch)
                                                                        <option value="{{ $branch->id }}" @selected((string) ($isDepartmentUpdate ? old('branch_id', $department->branch_id) : $department->branch_id) === (string) $branch->id)>{{ $branch->name }}</option>
                                                                    @endforeach
                                                                </select>
                                                            </div>
                                                            <div class="field">
                                                                <label class="field__label" for="dept-parent-{{ $department->id }}">واحد والد</label>
                                                                <select id="dept-parent-{{ $department->id }}" name="parent_id" class="select @class(['is-invalid' => $isDepartmentUpdate && $errors->has('parent_id')])">
                                                                    <option value="">بدون واحد والد</option>
                                                                    @foreach ($departments as $parent)
                                                                        @if ($parent->id !== $department->id)
                                                                            <option value="{{ $parent->id }}" @selected((string) ($isDepartmentUpdate ? old('parent_id', $department->parent_id) : $department->parent_id) === (string) $parent->id)>{{ $parent->name }}</option>
                                                                        @endif
                                                                    @endforeach
                                                                </select>
                                                                @if ($isDepartmentUpdate && $errors->has('parent_id'))
                                                                    <p class="field__error">{{ $errors->first('parent_id') }}</p>
                                                                @endif
                                                            </div>
                                                        </div>
                                                        <div class="form-actions">
                                                            <button type="submit" class="btn btn--primary btn--sm" data-busy-label="در حال ذخیره…">ذخیره</button>
                                                        </div>
                                                    </form>
                                                </div>
                                            </td>
                                        </tr>
                                    @endif
                                @endforeach
                            </tbody>
                        </table>
                    </div>
                @endif
            </div>
        </section>

        {{-- Positions --}}
        <section
            class="card"
            id="positions"
            aria-labelledby="positions-title"
            x-data="orgSection(@js($isPositionCreate), @js($openPositionEdit))"
        >
            <div class="card__header">
                <h2 class="card__title" id="positions-title">
                    <x-icon name="file" :size="18" />
                    عناوین شغلی
                    <span class="count-pill"><x-fa-num :value="$positions->count()" /></span>
                </h2>
                @if ($canManage)
                    <button
                        type="button"
                        class="btn btn--secondary btn--sm"
                        x-ref="addTrigger"
                        @click="openAdd()"
                        :aria-expanded="add ? 'true' : 'false'"
                        aria-controls="position-add-panel"
                    >
                        <x-icon name="plus" :size="16" />
                        افزودن عنوان
                    </button>
                @endif
            </div>

            @if ($canManage)
                <div
                    class="inline-add"
                    id="position-add-panel"
                    x-show="add"
                    x-cloak
                    x-transition:enter="motion-pop-enter"
                    x-transition:enter-start="motion-pop-enter-start"
                    x-transition:enter-end="motion-pop-enter-end"
                    x-transition:leave="motion-pop-leave"
                    x-transition:leave-start="motion-pop-leave-start"
                    x-transition:leave-end="motion-pop-leave-end"
                    x-ref="addPanel"
                    @keydown.escape.stop="closeAdd()"
                >
                    <div class="inline-add__body">
                        <form method="POST" action="{{ route('organization.positions.store') }}" class="form form--compact">
                            @csrf
                            <input type="hidden" name="_form" value="position.create">
                            <div class="form-grid form-grid--2">
                                <div class="field">
                                    <label class="field__label" for="new-pos-title">عنوان <span class="required-mark" aria-hidden="true">*</span></label>
                                    <input
                                        id="new-pos-title"
                                        name="title"
                                        class="input @class(['is-invalid' => $isPositionCreate && $errors->has('title')])"
                                        value="{{ $isPositionCreate ? old('title') : '' }}"
                                        required
                                    >
                                    @if ($isPositionCreate && $errors->has('title'))
                                        <p class="field__error">{{ $errors->first('title') }}</p>
                                    @endif
                                </div>
                                <div class="field">
                                    <label class="field__label" for="new-pos-code">کد <span class="required-mark" aria-hidden="true">*</span></label>
                                    <input
                                        id="new-pos-code"
                                        name="code"
                                        class="input ltr @class(['is-invalid' => $isPositionCreate && $errors->has('code')])"
                                        value="{{ $isPositionCreate ? old('code') : '' }}"
                                        required
                                    >
                                    @if ($isPositionCreate && $errors->has('code'))
                                        <p class="field__error">{{ $errors->first('code') }}</p>
                                    @endif
                                </div>
                            </div>
                            <div class="form-actions">
                                <button type="submit" class="btn btn--primary" data-busy-label="در حال ایجاد…">ایجاد عنوان</button>
                                <button type="button" class="btn btn--ghost" @click="closeAdd()">انصراف</button>
                            </div>
                        </form>
                    </div>
                </div>
            @endif

            <div class="card__body card__body--flush">
                @if ($positions->isEmpty())
                    <div class="empty-state empty-state--flush">
                        <span class="empty-state__icon"><x-icon name="file" :size="22" /></span>
                        <h3>هنوز عنوان شغلی ثبت نشده است</h3>
                        <p>عنوان شغلی در پروندهٔ کارمند و گزارش‌های بعدی استفاده می‌شود.</p>
                        @if ($canManage)
                            <div class="empty-state__actions">
                                <button type="button" class="btn btn--secondary" @click="openAdd()">افزودن عنوان</button>
                            </div>
                        @endif
                    </div>
                @else
                    <div class="table-wrap">
                        <table class="data-table" role="table">
                            <caption class="visually-hidden">عناوین شغلی شرکت</caption>
                            <thead>
                                <tr role="row">
                                    <th scope="col" role="columnheader">عنوان</th>
                                    <th scope="col" role="columnheader">کد</th>
                                    @if ($canManage)<th scope="col" role="columnheader">عملیات</th>@endif
                                </tr>
                            </thead>
                            <tbody>
                                @foreach ($positions as $position)
                                    @php($isPositionUpdate = $activeForm === 'position.update.'.$position->id)
                                    <tr role="row">
                                        <td role="cell"><span class="cell-label">عنوان</span><span>{{ $position->title }}</span></td>
                                        <td role="cell"><span class="cell-label">کد</span><span class="ltr">{{ $position->code }}</span></td>
                                        @if ($canManage)
                                            <td role="cell" class="table-actions-cell">
                                                <span class="cell-label">عملیات</span>
                                                <span class="table-actions">
                                                    <button
                                                        type="button"
                                                        class="text-link"
                                                        x-ref="trigger-{{ $position->id }}"
                                                        @click="toggleEdit({{ $position->id }})"
                                                        :aria-expanded="edit === {{ $position->id }} ? 'true' : 'false'"
                                                        aria-controls="position-editor-{{ $position->id }}"
                                                    >ویرایش</button>
                                                    <form
                                                        method="POST"
                                                        action="{{ route('organization.positions.destroy', $position) }}"
                                                        onsubmit="return confirm('این عنوان شغلی حذف شود؟ اگر کارمند داشته باشد حذف نمی‌شود.');"
                                                    >
                                                        @csrf
                                                        @method('DELETE')
                                                        <button type="submit" class="text-link text-link--danger">حذف</button>
                                                    </form>
                                                </span>
                                            </td>
                                        @endif
                                    </tr>
                                    @if ($canManage)
                                        <tr
                                            x-show="edit === {{ $position->id }}"
                                            x-cloak
                                            x-transition:enter="motion-fade-enter"
                                            x-transition:enter-start="motion-fade-enter-start"
                                            x-transition:enter-end="motion-fade-enter-end"
                                            x-transition:leave="motion-fade-leave"
                                            x-transition:leave-start="motion-fade-leave-start"
                                            x-transition:leave-end="motion-fade-leave-end"
                                            id="position-editor-{{ $position->id }}"
                                            role="row"
                                        >
                                            <td colspan="3" role="cell">
                                                <div
                                                    class="record-editor"
                                                    tabindex="-1"
                                                    x-ref="editor-{{ $position->id }}"
                                                    @keydown.escape.stop="closeEdit({{ $position->id }})"
                                                >
                                                    <div class="record-editor__head">
                                                        <h3 class="record-editor__title">ویرایش عنوان {{ $position->title }}</h3>
                                                        <button type="button" class="text-link" @click="closeEdit({{ $position->id }})">بستن</button>
                                                    </div>
                                                    <form method="POST" action="{{ route('organization.positions.update', $position) }}" class="form form--compact">
                                                        @csrf
                                                        @method('PUT')
                                                        <input type="hidden" name="_form" value="position.update.{{ $position->id }}">
                                                        <div class="form-grid form-grid--2">
                                                            <div class="field">
                                                                <label class="field__label" for="pos-title-{{ $position->id }}">عنوان</label>
                                                                <input
                                                                    id="pos-title-{{ $position->id }}"
                                                                    name="title"
                                                                    class="input @class(['is-invalid' => $isPositionUpdate && $errors->has('title')])"
                                                                    value="{{ $isPositionUpdate ? old('title', $position->title) : $position->title }}"
                                                                    required
                                                                >
                                                                @if ($isPositionUpdate && $errors->has('title'))
                                                                    <p class="field__error">{{ $errors->first('title') }}</p>
                                                                @endif
                                                            </div>
                                                            <div class="field">
                                                                <label class="field__label" for="pos-code-{{ $position->id }}">کد</label>
                                                                <input
                                                                    id="pos-code-{{ $position->id }}"
                                                                    name="code"
                                                                    class="input ltr @class(['is-invalid' => $isPositionUpdate && $errors->has('code')])"
                                                                    value="{{ $isPositionUpdate ? old('code', $position->code) : $position->code }}"
                                                                    required
                                                                >
                                                                @if ($isPositionUpdate && $errors->has('code'))
                                                                    <p class="field__error">{{ $errors->first('code') }}</p>
                                                                @endif
                                                            </div>
                                                        </div>
                                                        <div class="form-actions">
                                                            <button type="submit" class="btn btn--primary btn--sm" data-busy-label="در حال ذخیره…">ذخیره</button>
                                                        </div>
                                                    </form>
                                                </div>
                                            </td>
                                        </tr>
                                    @endif
                                @endforeach
                            </tbody>
                        </table>
                    </div>
                @endif
            </div>
        </section>
    </div>
@endsection
