@extends('layouts.app')

@section('title', 'سازمان — کابین حقوق و بیمه ۱۴۰۵')

@section('content')
    @php($canManage = auth()->user()->can('organization.manage'))

    <div class="page-header">
        <div class="page-header__text">
            <h1>ساختار سازمانی</h1>
            <p class="page-header__description">
                شعبه‌ها، واحدها و عناوین شغلی این شرکت. همهٔ رکوردها فقط به همین شرکت تعلق دارند.
            </p>
        </div>
    </div>

    @include('partials.errors')

    <div class="stack">
        <section class="card" aria-labelledby="branches-title">
            <div class="card__header">
                <h2 class="card__title" id="branches-title">
                    <x-icon name="building" :size="18" />
                    شعبه‌ها
                    <span class="count-pill">{{ $branches->count() }}</span>
                </h2>
            </div>

            <div class="card__body card__body--flush">
                @if ($branches->isEmpty())
                    <div class="empty-state" style="border: 0; border-radius: 0;">
                        <span class="empty-state__icon"><x-icon name="building" :size="22" /></span>
                        <h3>هنوز شعبه‌ای ثبت نشده است</h3>
                        <p>هر شرکت حداقل یک شعبه دارد؛ نام و کد شعبه را ثبت کنید.</p>
                    </div>
                @else
                    <div class="table-wrap">
                        <table class="data-table">
                            <thead>
                                <tr>
                                    <th scope="col">نام</th>
                                    <th scope="col">کد</th>
                                    <th scope="col">شمارهٔ بیمه</th>
                                    <th scope="col">نشانی</th>
                                    @if ($canManage)<th scope="col">عملیات</th>@endif
                                </tr>
                            </thead>
                            <tbody>
                                @foreach ($branches as $branch)
                                    <tr>
                                        <td data-label="نام">{{ $branch->name }}</td>
                                        <td class="ltr" data-label="کد">{{ $branch->code }}</td>
                                        <td class="ltr" data-label="شمارهٔ بیمه">{{ $branch->insurance_no ?? '—' }}</td>
                                        <td data-label="نشانی">{{ $branch->address ?? '—' }}</td>
                                        @if ($canManage)
                                            <td data-label="عملیات">
                                                <details class="inline-edit">
                                                    <summary>ویرایش</summary>
                                                    <form method="POST" action="{{ route('organization.branches.update', $branch) }}" class="form form--compact">
                                                        @csrf
                                                        @method('PUT')
                                                        <div class="form-grid form-grid--2">
                                                            <div class="field">
                                                                <label class="field__label" for="branch-name-{{ $branch->id }}">نام</label>
                                                                <input id="branch-name-{{ $branch->id }}" name="name" class="input" value="{{ $branch->name }}" required>
                                                            </div>
                                                            <div class="field">
                                                                <label class="field__label" for="branch-code-{{ $branch->id }}">کد</label>
                                                                <input id="branch-code-{{ $branch->id }}" name="code" class="input ltr" value="{{ $branch->code }}" required>
                                                            </div>
                                                            <div class="field">
                                                                <label class="field__label" for="branch-ins-{{ $branch->id }}">شمارهٔ بیمه</label>
                                                                <input id="branch-ins-{{ $branch->id }}" name="insurance_no" class="input ltr" value="{{ $branch->insurance_no }}">
                                                            </div>
                                                            <div class="field">
                                                                <label class="field__label" for="branch-address-{{ $branch->id }}">نشانی</label>
                                                                <input id="branch-address-{{ $branch->id }}" name="address" class="input" value="{{ $branch->address }}">
                                                            </div>
                                                        </div>
                                                        <div class="form-actions">
                                                            <button type="submit" class="btn btn--primary btn--sm">ذخیره</button>
                                                        </div>
                                                    </form>
                                                </details>
                                            </td>
                                        @endif
                                    </tr>
                                @endforeach
                            </tbody>
                        </table>
                    </div>
                @endif
            </div>

            @if ($canManage)
                <div class="card__footer">
                    <details class="inline-panel">
                        <summary>افزودن شعبه</summary>
                        <div class="inline-panel__body">
                            <form method="POST" action="{{ route('organization.branches.store') }}" class="form form--compact">
                                @csrf
                                <div class="form-grid form-grid--2">
                                    <div class="field">
                                        <label class="field__label" for="new-branch-name">نام شعبه <span class="required-mark" aria-hidden="true">*</span></label>
                                        <input id="new-branch-name" name="name" class="input" value="{{ old('name') }}" required>
                                    </div>
                                    <div class="field">
                                        <label class="field__label" for="new-branch-code">کد <span class="required-mark" aria-hidden="true">*</span></label>
                                        <input id="new-branch-code" name="code" class="input ltr" value="{{ old('code') }}" required>
                                    </div>
                                    <div class="field">
                                        <label class="field__label" for="new-branch-ins">شمارهٔ بیمه</label>
                                        <input id="new-branch-ins" name="insurance_no" class="input ltr" value="{{ old('insurance_no') }}">
                                    </div>
                                    <div class="field">
                                        <label class="field__label" for="new-branch-address">نشانی</label>
                                        <input id="new-branch-address" name="address" class="input" value="{{ old('address') }}">
                                    </div>
                                </div>
                                <div class="form-actions">
                                    <button type="submit" class="btn btn--primary">ایجاد شعبه</button>
                                </div>
                            </form>
                        </div>
                    </details>
                </div>
            @endif
        </section>

        <section class="card" aria-labelledby="departments-title">
            <div class="card__header">
                <h2 class="card__title" id="departments-title">
                    <x-icon name="briefcase" :size="18" />
                    واحدهای سازمانی
                    <span class="count-pill">{{ $departments->count() }}</span>
                </h2>
            </div>

            <div class="card__body card__body--flush">
                @if ($departments->isEmpty())
                    <div class="empty-state" style="border: 0; border-radius: 0;">
                        <span class="empty-state__icon"><x-icon name="briefcase" :size="22" /></span>
                        <h3>هنوز واحد سازمانی ثبت نشده است</h3>
                        <p>واحدها برای گروه‌بندی کارمندان و گزارش‌های بعدی لازم‌اند.</p>
                    </div>
                @else
                    <div class="table-wrap">
                        <table class="data-table">
                            <thead>
                                <tr>
                                    <th scope="col">نام</th>
                                    <th scope="col">شعبه</th>
                                    @if ($canManage)<th scope="col">عملیات</th>@endif
                                </tr>
                            </thead>
                            <tbody>
                                @foreach ($departments as $department)
                                    <tr>
                                        <td data-label="نام">{{ $department->name }}</td>
                                        <td data-label="شعبه">{{ $department->branch?->name ?? '—' }}</td>
                                        @if ($canManage)
                                            <td data-label="عملیات">
                                                <details class="inline-edit">
                                                    <summary>ویرایش</summary>
                                                    <form method="POST" action="{{ route('organization.departments.update', $department) }}" class="form form--compact">
                                                        @csrf
                                                        @method('PUT')
                                                        <div class="form-grid form-grid--2">
                                                            <div class="field">
                                                                <label class="field__label" for="dept-name-{{ $department->id }}">نام</label>
                                                                <input id="dept-name-{{ $department->id }}" name="name" class="input" value="{{ $department->name }}" required>
                                                            </div>
                                                            <div class="field">
                                                                <label class="field__label" for="dept-branch-{{ $department->id }}">شعبه</label>
                                                                <select id="dept-branch-{{ $department->id }}" name="branch_id" class="select">
                                                                    <option value="">بدون شعبه</option>
                                                                    @foreach ($branches as $branch)
                                                                        <option value="{{ $branch->id }}" @selected($department->branch_id === $branch->id)>{{ $branch->name }}</option>
                                                                    @endforeach
                                                                </select>
                                                            </div>
                                                        </div>
                                                        <div class="form-actions">
                                                            <button type="submit" class="btn btn--primary btn--sm">ذخیره</button>
                                                        </div>
                                                    </form>
                                                </details>
                                            </td>
                                        @endif
                                    </tr>
                                @endforeach
                            </tbody>
                        </table>
                    </div>
                @endif
            </div>

            @if ($canManage)
                <div class="card__footer">
                    <details class="inline-panel">
                        <summary>افزودن واحد سازمانی</summary>
                        <div class="inline-panel__body">
                            <form method="POST" action="{{ route('organization.departments.store') }}" class="form form--compact">
                                @csrf
                                <div class="form-grid form-grid--2">
                                    <div class="field">
                                        <label class="field__label" for="new-dept-name">نام واحد <span class="required-mark" aria-hidden="true">*</span></label>
                                        <input id="new-dept-name" name="name" class="input" value="{{ old('name') }}" required>
                                    </div>
                                    <div class="field">
                                        <label class="field__label" for="new-dept-branch">شعبه</label>
                                        <select id="new-dept-branch" name="branch_id" class="select">
                                            <option value="">بدون شعبه</option>
                                            @foreach ($branches as $branch)
                                                <option value="{{ $branch->id }}" @selected((string) old('branch_id') === (string) $branch->id)>{{ $branch->name }}</option>
                                            @endforeach
                                        </select>
                                    </div>
                                </div>
                                <div class="form-actions">
                                    <button type="submit" class="btn btn--primary">ایجاد واحد</button>
                                </div>
                            </form>
                        </div>
                    </details>
                </div>
            @endif
        </section>

        <section class="card" aria-labelledby="positions-title">
            <div class="card__header">
                <h2 class="card__title" id="positions-title">
                    <x-icon name="file" :size="18" />
                    عناوین شغلی
                    <span class="count-pill">{{ $positions->count() }}</span>
                </h2>
            </div>

            <div class="card__body card__body--flush">
                @if ($positions->isEmpty())
                    <div class="empty-state" style="border: 0; border-radius: 0;">
                        <span class="empty-state__icon"><x-icon name="file" :size="22" /></span>
                        <h3>هنوز عنوان شغلی ثبت نشده است</h3>
                        <p>عنوان شغلی در پروندهٔ کارمند و گزارش‌های بعدی استفاده می‌شود.</p>
                    </div>
                @else
                    <div class="table-wrap">
                        <table class="data-table">
                            <thead>
                                <tr>
                                    <th scope="col">عنوان</th>
                                    <th scope="col">کد</th>
                                    @if ($canManage)<th scope="col">عملیات</th>@endif
                                </tr>
                            </thead>
                            <tbody>
                                @foreach ($positions as $position)
                                    <tr>
                                        <td data-label="عنوان">{{ $position->title }}</td>
                                        <td class="ltr" data-label="کد">{{ $position->code }}</td>
                                        @if ($canManage)
                                            <td data-label="عملیات">
                                                <details class="inline-edit">
                                                    <summary>ویرایش</summary>
                                                    <form method="POST" action="{{ route('organization.positions.update', $position) }}" class="form form--compact">
                                                        @csrf
                                                        @method('PUT')
                                                        <div class="form-grid form-grid--2">
                                                            <div class="field">
                                                                <label class="field__label" for="pos-title-{{ $position->id }}">عنوان</label>
                                                                <input id="pos-title-{{ $position->id }}" name="title" class="input" value="{{ $position->title }}" required>
                                                            </div>
                                                            <div class="field">
                                                                <label class="field__label" for="pos-code-{{ $position->id }}">کد</label>
                                                                <input id="pos-code-{{ $position->id }}" name="code" class="input ltr" value="{{ $position->code }}" required>
                                                            </div>
                                                        </div>
                                                        <div class="form-actions">
                                                            <button type="submit" class="btn btn--primary btn--sm">ذخیره</button>
                                                        </div>
                                                    </form>
                                                </details>
                                            </td>
                                        @endif
                                    </tr>
                                @endforeach
                            </tbody>
                        </table>
                    </div>
                @endif
            </div>

            @if ($canManage)
                <div class="card__footer">
                    <details class="inline-panel">
                        <summary>افزودن عنوان شغلی</summary>
                        <div class="inline-panel__body">
                            <form method="POST" action="{{ route('organization.positions.store') }}" class="form form--compact">
                                @csrf
                                <div class="form-grid form-grid--2">
                                    <div class="field">
                                        <label class="field__label" for="new-pos-title">عنوان <span class="required-mark" aria-hidden="true">*</span></label>
                                        <input id="new-pos-title" name="title" class="input" value="{{ old('title') }}" required>
                                    </div>
                                    <div class="field">
                                        <label class="field__label" for="new-pos-code">کد <span class="required-mark" aria-hidden="true">*</span></label>
                                        <input id="new-pos-code" name="code" class="input ltr" value="{{ old('code') }}" required>
                                    </div>
                                </div>
                                <div class="form-actions">
                                    <button type="submit" class="btn btn--primary">ایجاد عنوان</button>
                                </div>
                            </form>
                        </div>
                    </details>
                </div>
            @endif
        </section>
    </div>
@endsection
