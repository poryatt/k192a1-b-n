@extends('layouts.app')

@section('title', 'کارمندان — کابین حقوق و بیمه ۱۴۰۵')

@section('content')
    <div class="page-head page-head--wide">
        <div>
            <p class="eyebrow">پروندهٔ افراد</p>
            <h1>کارمندان</h1>
            <p class="lead">پروندهٔ پایهٔ کارمندان این شرکت. قرارداد و حقوق در گام‌های بعدی اضافه می‌شود.</p>
        </div>
        @can('create', App\Models\Employee::class)
            <a class="btn btn--primary" href="{{ route('employees.create') }}">افزودن کارمند</a>
        @endcan
    </div>

    <form method="GET" action="{{ route('employees.index') }}" class="filter-bar" role="search">
        <div class="form-field form-field--grow">
            <label for="q">جست‌وجو</label>
            <input id="q" name="q" type="search" value="{{ $term }}" placeholder="نام، شمارهٔ کارمندی یا کد ملی">
        </div>
        <div class="form-field">
            <label for="status">وضعیت</label>
            <select id="status" name="status">
                <option value="">همه</option>
                <option value="active" @selected($status === 'active')>فعال</option>
                <option value="suspended" @selected($status === 'suspended')>معلق</option>
                <option value="terminated" @selected($status === 'terminated')>پایان همکاری</option>
            </select>
        </div>
        <button type="submit" class="btn btn--quiet">اعمال</button>
        @if ($term !== '' || $status !== '')
            <a class="btn btn--quiet" href="{{ route('employees.index') }}">پاک کردن</a>
        @endif
    </form>

    @if ($employees->isEmpty())
        <div class="empty-state">
            @if ($term !== '' || $status !== '')
                <h2>نتیجه‌ای یافت نشد</h2>
                <p>فیلترها را تغییر دهید یا همهٔ کارمندان را ببینید.</p>
                <a class="btn btn--quiet" href="{{ route('employees.index') }}">حذف فیلترها</a>
            @else
                <h2>هنوز کارمندی ثبت نشده است</h2>
                <p>پروندهٔ کارمند شامل نام، کد ملی رمزنگاری‌شده، تاریخ استخدام و واحد سازمانی است.</p>
                @can('create', App\Models\Employee::class)
                    <a class="btn btn--primary" href="{{ route('employees.create') }}">افزودن اولین کارمند</a>
                @endcan
            @endif
        </div>
    @else
        <div class="table-wrap">
            <table class="data-table">
                <caption class="visually-hidden">فهرست کارمندان شرکت</caption>
                <thead>
                    <tr>
                        <th scope="col">شمارهٔ کارمندی</th>
                        <th scope="col">نام</th>
                        <th scope="col">واحد</th>
                        <th scope="col">عنوان شغلی</th>
                        <th scope="col">وضعیت</th>
                        <th scope="col">عملیات</th>
                    </tr>
                </thead>
                <tbody>
                    @foreach ($employees as $employee)
                        <tr>
                            <td class="ltr">{{ $employee->employee_no }}</td>
                            <td><a href="{{ route('employees.show', $employee) }}">{{ $employee->full_name }}</a></td>
                            <td>{{ $employee->department?->name ?? '—' }}</td>
                            <td>{{ $employee->position?->title ?? '—' }}</td>
                            <td>@include('partials.status-badge', ['status' => $employee->status])</td>
                            <td class="table-actions">
                                <a href="{{ route('employees.show', $employee) }}">مشاهده</a>
                                @can('update', $employee)
                                    <a href="{{ route('employees.edit', $employee) }}">ویرایش</a>
                                @endcan
                            </td>
                        </tr>
                    @endforeach
                </tbody>
            </table>
        </div>

        @include('partials.pagination', ['paginator' => $employees])
    @endif
@endsection
