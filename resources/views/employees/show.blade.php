@extends('layouts.app')

@section('title', $employee->full_name.' — کابین')

@section('content')
    <nav class="breadcrumb" aria-label="مسیر صفحه">
        <a href="{{ route('employees.index') }}">کارمندان</a>
        <span aria-hidden="true">/</span>
        <span aria-current="page">{{ $employee->full_name }}</span>
    </nav>

    <div class="page-head page-head--wide">
        <div>
            <p class="eyebrow">پروندهٔ کارمند</p>
            <h1>{{ $employee->full_name }}</h1>
            <p>
                @include('partials.status-badge', ['status' => $employee->status])
                <span class="ltr">#{{ $employee->employee_no }}</span>
            </p>
        </div>
        @can('update', $employee)
            <a class="btn btn--quiet" href="{{ route('employees.edit', $employee) }}">ویرایش پرونده</a>
        @endcan
    </div>

    <div class="grid">
        <section class="card" aria-labelledby="identity-title">
            <h2 id="identity-title">هویت</h2>
            <dl class="fact-list">
                <dt>کد ملی</dt>
                <dd class="ltr">{{ $employee->masked_national_id }} <span class="form-hint">(رمزنگاری‌شده)</span></dd>
                <dt>تاریخ تولد</dt>
                <dd>{{ $birthDateJalali ?? '—' }}</dd>
                <dt>شمارهٔ بیمه</dt>
                <dd class="ltr">{{ $employee->insurance_number ?? '—' }}</dd>
            </dl>
        </section>

        <section class="card" aria-labelledby="work-title">
            <h2 id="work-title">همکاری</h2>
            <dl class="fact-list">
                <dt>تاریخ استخدام</dt>
                <dd>{{ $hireDateJalali ?? '—' }}</dd>
                <dt>پایان همکاری</dt>
                <dd>{{ $terminationDateJalali ?? '—' }}</dd>
                <dt>شعبه</dt>
                <dd>{{ $employee->branch?->name ?? '—' }}</dd>
                <dt>واحد سازمانی</dt>
                <dd>{{ $employee->department?->name ?? '—' }}</dd>
                <dt>عنوان شغلی</dt>
                <dd>{{ $employee->position?->title ?? '—' }}</dd>
            </dl>
        </section>
    </div>

    <div class="notice" role="note">
        <strong>قرارداد و حقوق ثبت نشده است.</strong>
        این پرونده فقط اطلاعات پایه دارد. مبالغ قرارداد، مزایا و محاسبهٔ حقوق در گام بعدی و پس از تأیید قواعد اضافه می‌شود.
    </div>
@endsection
