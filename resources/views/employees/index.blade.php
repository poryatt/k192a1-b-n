@extends('layouts.app')

@section('title', 'کارمندان — کابین حقوق و بیمه ۱۴۰۵')

@section('content')
    <div class="page-header">
        <div class="page-header__text">
            <h1>کارمندان</h1>
            <p class="page-header__description">
                پروندهٔ پایهٔ کارمندان این شرکت. قرارداد و حقوق در گام‌های بعدی اضافه می‌شود.
            </p>
        </div>
        <div class="page-header__actions">
            @can('create', App\Models\Employee::class)
                <a class="btn btn--primary" href="{{ route('employees.create') }}">
                    <x-icon name="plus" :size="18" />
                    افزودن کارمند
                </a>
            @endcan
        </div>
    </div>

    <form method="POST" action="{{ route('employees.search') }}" class="filter-bar" role="search">
        @csrf
        <div class="field field--grow search-field">
            <label class="field__label" for="q">جست‌وجو</label>
            <x-icon name="search" :size="18" />
            <input
                id="q"
                class="input"
                name="q"
                type="search"
                value=""
                placeholder="نام، شمارهٔ کارمندی یا کد ملی"
                autocomplete="off"
            >
        </div>
        <div class="field">
            <label class="field__label" for="status">وضعیت</label>
            <select id="status" name="status" class="select">
                <option value="">همه</option>
                <option value="active" @selected($status === 'active')>فعال</option>
                <option value="suspended" @selected($status === 'suspended')>معلق</option>
                <option value="terminated" @selected($status === 'terminated')>پایان همکاری</option>
            </select>
        </div>
        <button type="submit" class="btn btn--secondary">اعمال فیلتر</button>
        @if ($hasFilters)
            <button type="submit" name="clear" value="1" class="btn btn--ghost">پاک کردن</button>
        @endif
    </form>

    @if ($employees->isEmpty())
        <div class="empty-state">
            @if ($hasFilters)
                <span class="empty-state__icon"><x-icon name="search" :size="22" /></span>
                <h2>نتیجه‌ای یافت نشد</h2>
                <p>فیلترها را تغییر دهید یا همهٔ کارمندان را ببینید.</p>
                <div class="empty-state__actions">
                    <a class="btn btn--secondary" href="{{ route('employees.index') }}">حذف فیلترها</a>
                </div>
            @else
                <span class="empty-state__icon"><x-icon name="users" :size="22" /></span>
                <h2>هنوز کارمندی ثبت نشده است</h2>
                <p>پروندهٔ کارمند شامل نام، کد ملی رمزنگاری‌شده، تاریخ استخدام و واحد سازمانی است.</p>
                @can('create', App\Models\Employee::class)
                    <div class="empty-state__actions">
                        <a class="btn btn--primary" href="{{ route('employees.create') }}">
                            <x-icon name="plus" :size="18" />
                            افزودن اولین کارمند
                        </a>
                    </div>
                @endcan
            @endif
        </div>
    @else
        <div class="table-surface">
            <div class="table-toolbar">
                <h2 class="table-toolbar__title">
                    <x-icon name="users" :size="16" />
                    فهرست کارمندان
                    <span class="count-pill"><x-fa-num :value="$employees->total()" /></span>
                </h2>
                <span class="card__meta">
                    صفحهٔ <x-fa-num :value="$employees->currentPage()" /> از <x-fa-num :value="$employees->lastPage()" />
                </span>
            </div>

            <div class="table-wrap">
                <table class="data-table" role="table">
                    <caption class="visually-hidden">فهرست کارمندان شرکت</caption>
                    <thead>
                        <tr role="row">
                            <th scope="col" role="columnheader">کارمند</th>
                            <th scope="col" role="columnheader">شمارهٔ کارمندی</th>
                            <th scope="col" role="columnheader">واحد</th>
                            <th scope="col" role="columnheader">عنوان شغلی</th>
                            <th scope="col" role="columnheader">وضعیت</th>
                            <th scope="col" role="columnheader">عملیات</th>
                        </tr>
                    </thead>
                    <tbody>
                        @foreach ($employees as $employee)
                            <tr role="row">
                                <td role="cell">
                                    <span class="cell-label">کارمند</span>
                                    <span class="cell-primary">
                                        <a class="cell-primary__title" href="{{ route('employees.show', $employee) }}">{{ $employee->full_name }}</a>
                                        <span class="cell-primary__meta">کد ملی: <span class="ltr">{{ $employee->masked_national_id }}</span></span>
                                    </span>
                                </td>
                                <td role="cell"><span class="cell-label">شمارهٔ کارمندی</span><span class="ltr">{{ $employee->employee_no }}</span></td>
                                <td role="cell"><span class="cell-label">واحد</span><span>{{ $employee->department?->name ?? '—' }}</span></td>
                                <td role="cell"><span class="cell-label">عنوان شغلی</span><span>{{ $employee->position?->title ?? '—' }}</span></td>
                                <td role="cell"><span class="cell-label">وضعیت</span><x-status-badge :status="$employee->status" /></td>
                                <td role="cell" class="table-actions-cell">
                                    <span class="cell-label">عملیات</span>
                                    <span class="table-actions">
                                        <a class="text-link" href="{{ route('employees.show', $employee) }}" aria-label="مشاهدهٔ پروندهٔ {{ $employee->full_name }}">مشاهده</a>
                                        @can('update', $employee)
                                            <a class="text-link text-link--quiet" href="{{ route('employees.edit', $employee) }}" aria-label="ویرایش پروندهٔ {{ $employee->full_name }}">ویرایش</a>
                                        @endcan
                                    </span>
                                </td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>

            <div class="table-footer">
                @include('partials.pagination', ['paginator' => $employees])
            </div>
        </div>
    @endif
@endsection
