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

    <form method="GET" action="{{ route('employees.index') }}" class="filter-bar" role="search">
        <div class="field field--grow search-field">
            <label class="field__label" for="q">جست‌وجو</label>
            <x-icon name="search" :size="18" />
            <input
                id="q"
                class="input"
                name="q"
                type="search"
                value="{{ $term }}"
                placeholder="نام، شمارهٔ کارمندی یا کد ملی"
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
        @if ($term !== '' || $status !== '')
            <a class="btn btn--ghost" href="{{ route('employees.index') }}">پاک کردن</a>
        @endif
    </form>

    @if ($employees->isEmpty())
        <div class="empty-state">
            @if ($term !== '' || $status !== '')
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
                <span class="table-toolbar__title">
                    <x-icon name="users" :size="16" />
                    فهرست کارمندان
                    <span class="count-pill">{{ $employees->total() }}</span>
                </span>
                <span class="card__meta">صفحهٔ {{ $employees->currentPage() }} از {{ $employees->lastPage() }}</span>
            </div>

            <div class="table-wrap">
                <table class="data-table">
                    <caption class="visually-hidden">فهرست کارمندان شرکت</caption>
                    <thead>
                        <tr>
                            <th scope="col">کارمند</th>
                            <th scope="col">شمارهٔ کارمندی</th>
                            <th scope="col">واحد</th>
                            <th scope="col">عنوان شغلی</th>
                            <th scope="col">وضعیت</th>
                            <th scope="col">عملیات</th>
                        </tr>
                    </thead>
                    <tbody>
                        @foreach ($employees as $employee)
                            <tr>
                                <td data-label="کارمند">
                                    <span class="cell-primary">
                                        <a class="cell-primary__title" href="{{ route('employees.show', $employee) }}">{{ $employee->full_name }}</a>
                                        <span class="cell-primary__meta">کد ملی: <span class="ltr">{{ $employee->masked_national_id }}</span></span>
                                    </span>
                                </td>
                                <td class="ltr" data-label="شمارهٔ کارمندی">{{ $employee->employee_no }}</td>
                                <td data-label="واحد">{{ $employee->department?->name ?? '—' }}</td>
                                <td data-label="عنوان شغلی">{{ $employee->position?->title ?? '—' }}</td>
                                <td data-label="وضعیت"><x-status-badge :status="$employee->status" /></td>
                                <td data-label="عملیات">
                                    <span class="table-actions">
                                        <a class="text-link" href="{{ route('employees.show', $employee) }}">مشاهده</a>
                                        @can('update', $employee)
                                            <a class="text-link text-link--quiet" href="{{ route('employees.edit', $employee) }}">ویرایش</a>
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
