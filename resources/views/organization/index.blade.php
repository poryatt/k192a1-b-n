@extends('layouts.app')

@section('title', 'سازمان — کابین حقوق و بیمه ۱۴۰۵')

@section('content')
    @php($canManage = auth()->user()->can('organization.manage'))

    <div class="page-head">
        <p class="eyebrow">ساختار سازمانی</p>
        <h1>سازمان</h1>
        <p class="lead">شعبه‌ها، واحدها و عناوین شغلی این شرکت. همهٔ رکوردها فقط به همین شرکت تعلق دارند.</p>
    </div>

    @include('partials.errors')

    <section class="card" aria-labelledby="branches-title">
        <div class="section-head">
            <h2 id="branches-title">شعبه‌ها</h2>
            <span class="count-badge">{{ $branches->count() }}</span>
        </div>

        @if ($branches->isEmpty())
            <p class="muted">هنوز شعبه‌ای ثبت نشده است.</p>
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
                                <td>{{ $branch->name }}</td>
                                <td class="ltr">{{ $branch->code }}</td>
                                <td class="ltr">{{ $branch->insurance_no ?? '—' }}</td>
                                <td>{{ $branch->address ?? '—' }}</td>
                                @if ($canManage)
                                    <td>
                                        <details class="inline-edit">
                                            <summary>ویرایش</summary>
                                            <form method="POST" action="{{ route('organization.branches.update', $branch) }}" class="form form--compact">
                                                @csrf
                                                @method('PUT')
                                                <div class="form-field">
                                                    <label for="branch-name-{{ $branch->id }}">نام</label>
                                                    <input id="branch-name-{{ $branch->id }}" name="name" value="{{ $branch->name }}" required>
                                                </div>
                                                <div class="form-field">
                                                    <label for="branch-code-{{ $branch->id }}">کد</label>
                                                    <input id="branch-code-{{ $branch->id }}" name="code" class="ltr" value="{{ $branch->code }}" required>
                                                </div>
                                                <div class="form-field">
                                                    <label for="branch-ins-{{ $branch->id }}">شمارهٔ بیمه</label>
                                                    <input id="branch-ins-{{ $branch->id }}" name="insurance_no" class="ltr" value="{{ $branch->insurance_no }}">
                                                </div>
                                                <div class="form-field">
                                                    <label for="branch-address-{{ $branch->id }}">نشانی</label>
                                                    <input id="branch-address-{{ $branch->id }}" name="address" value="{{ $branch->address }}">
                                                </div>
                                                <button type="submit" class="btn btn--primary btn--sm">ذخیره</button>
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

        @if ($canManage)
            <details class="add-panel">
                <summary>افزودن شعبه</summary>
                <form method="POST" action="{{ route('organization.branches.store') }}" class="form form--compact">
                    @csrf
                    <div class="form-row">
                        <div class="form-field">
                            <label for="new-branch-name">نام شعبه <span aria-hidden="true">*</span></label>
                            <input id="new-branch-name" name="name" value="{{ old('name') }}" required>
                        </div>
                        <div class="form-field">
                            <label for="new-branch-code">کد <span aria-hidden="true">*</span></label>
                            <input id="new-branch-code" name="code" class="ltr" value="{{ old('code') }}" required>
                        </div>
                    </div>
                    <div class="form-row">
                        <div class="form-field">
                            <label for="new-branch-ins">شمارهٔ بیمه</label>
                            <input id="new-branch-ins" name="insurance_no" class="ltr" value="{{ old('insurance_no') }}">
                        </div>
                        <div class="form-field">
                            <label for="new-branch-address">نشانی</label>
                            <input id="new-branch-address" name="address" value="{{ old('address') }}">
                        </div>
                    </div>
                    <button type="submit" class="btn btn--primary">ایجاد شعبه</button>
                </form>
            </details>
        @endif
    </section>

    <section class="card" aria-labelledby="departments-title">
        <div class="section-head">
            <h2 id="departments-title">واحدهای سازمانی</h2>
            <span class="count-badge">{{ $departments->count() }}</span>
        </div>

        @if ($departments->isEmpty())
            <p class="muted">هنوز واحد سازمانی ثبت نشده است.</p>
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
                                <td>{{ $department->name }}</td>
                                <td>{{ $department->branch?->name ?? '—' }}</td>
                                @if ($canManage)
                                    <td>
                                        <details class="inline-edit">
                                            <summary>ویرایش</summary>
                                            <form method="POST" action="{{ route('organization.departments.update', $department) }}" class="form form--compact">
                                                @csrf
                                                @method('PUT')
                                                <div class="form-field">
                                                    <label for="dept-name-{{ $department->id }}">نام</label>
                                                    <input id="dept-name-{{ $department->id }}" name="name" value="{{ $department->name }}" required>
                                                </div>
                                                <div class="form-field">
                                                    <label for="dept-branch-{{ $department->id }}">شعبه</label>
                                                    <select id="dept-branch-{{ $department->id }}" name="branch_id">
                                                        <option value="">بدون شعبه</option>
                                                        @foreach ($branches as $branch)
                                                            <option value="{{ $branch->id }}" @selected($department->branch_id === $branch->id)>{{ $branch->name }}</option>
                                                        @endforeach
                                                    </select>
                                                </div>
                                                <button type="submit" class="btn btn--primary btn--sm">ذخیره</button>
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

        @if ($canManage)
            <details class="add-panel">
                <summary>افزودن واحد سازمانی</summary>
                <form method="POST" action="{{ route('organization.departments.store') }}" class="form form--compact">
                    @csrf
                    <div class="form-row">
                        <div class="form-field">
                            <label for="new-dept-name">نام واحد <span aria-hidden="true">*</span></label>
                            <input id="new-dept-name" name="name" value="{{ old('name') }}" required>
                        </div>
                        <div class="form-field">
                            <label for="new-dept-branch">شعبه</label>
                            <select id="new-dept-branch" name="branch_id">
                                <option value="">بدون شعبه</option>
                                @foreach ($branches as $branch)
                                    <option value="{{ $branch->id }}" @selected((string) old('branch_id') === (string) $branch->id)>{{ $branch->name }}</option>
                                @endforeach
                            </select>
                        </div>
                    </div>
                    <button type="submit" class="btn btn--primary">ایجاد واحد</button>
                </form>
            </details>
        @endif
    </section>

    <section class="card" aria-labelledby="positions-title">
        <div class="section-head">
            <h2 id="positions-title">عناوین شغلی</h2>
            <span class="count-badge">{{ $positions->count() }}</span>
        </div>

        @if ($positions->isEmpty())
            <p class="muted">هنوز عنوان شغلی ثبت نشده است.</p>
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
                                <td>{{ $position->title }}</td>
                                <td class="ltr">{{ $position->code }}</td>
                                @if ($canManage)
                                    <td>
                                        <details class="inline-edit">
                                            <summary>ویرایش</summary>
                                            <form method="POST" action="{{ route('organization.positions.update', $position) }}" class="form form--compact">
                                                @csrf
                                                @method('PUT')
                                                <div class="form-field">
                                                    <label for="pos-title-{{ $position->id }}">عنوان</label>
                                                    <input id="pos-title-{{ $position->id }}" name="title" value="{{ $position->title }}" required>
                                                </div>
                                                <div class="form-field">
                                                    <label for="pos-code-{{ $position->id }}">کد</label>
                                                    <input id="pos-code-{{ $position->id }}" name="code" class="ltr" value="{{ $position->code }}" required>
                                                </div>
                                                <button type="submit" class="btn btn--primary btn--sm">ذخیره</button>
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

        @if ($canManage)
            <details class="add-panel">
                <summary>افزودن عنوان شغلی</summary>
                <form method="POST" action="{{ route('organization.positions.store') }}" class="form form--compact">
                    @csrf
                    <div class="form-row">
                        <div class="form-field">
                            <label for="new-pos-title">عنوان <span aria-hidden="true">*</span></label>
                            <input id="new-pos-title" name="title" value="{{ old('title') }}" required>
                        </div>
                        <div class="form-field">
                            <label for="new-pos-code">کد <span aria-hidden="true">*</span></label>
                            <input id="new-pos-code" name="code" class="ltr" value="{{ old('code') }}" required>
                        </div>
                    </div>
                    <button type="submit" class="btn btn--primary">ایجاد عنوان</button>
                </form>
            </details>
        @endif
    </section>
@endsection
