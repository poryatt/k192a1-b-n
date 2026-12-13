@extends('layouts.app')

@section('title', 'داشبورد — کابین حقوق و بیمه ۱۴۰۵')

@section('content')
    <div class="page-head">
        <p class="eyebrow">امروز {{ $today }}</p>
        <h1>داشبورد {{ $company->name }}</h1>
        <p class="lead">وضعیت پایهٔ سازمان و افراد. محاسبهٔ حقوق در این نسخه وجود ندارد.</p>
    </div>

    <div class="notice notice--warning" role="status">
        <strong>دورهٔ حقوق تعریف نشده است.</strong>
        تا وقتی بستهٔ قواعد تأییدشده و دورهٔ باز وجود نداشته باشد، هیچ محاسبه‌ای انجام نمی‌شود.
    </div>

    <div class="stat-grid">
        <a class="stat-card" href="{{ route('employees.index') }}">
            <span class="stat-card__label">کارمندان فعال</span>
            <span class="stat-card__value">{{ $employeeCounts->get('active', 0) }}</span>
        </a>
        <div class="stat-card">
            <span class="stat-card__label">شعبه‌ها</span>
            <span class="stat-card__value">{{ $branchCount }}</span>
        </div>
        <div class="stat-card">
            <span class="stat-card__label">واحدهای سازمانی</span>
            <span class="stat-card__value">{{ $departmentCount }}</span>
        </div>
        <div class="stat-card">
            <span class="stat-card__label">عناوین شغلی</span>
            <span class="stat-card__value">{{ $positionCount }}</span>
        </div>
    </div>

    @if ($employeeCounts->isEmpty())
        <div class="empty-state">
            <h2>هنوز کارمندی ثبت نشده است</h2>
            <p>برای شروع، ابتدا شعبه و واحد سازمانی بسازید، سپس پروندهٔ اولین کارمند را ثبت کنید.</p>
            <div class="button-row">
                @if (auth()->user()->can('organization.view'))
                    <a class="btn btn--quiet" href="{{ route('organization.index') }}">تنظیم سازمان</a>
                @endif
                @can('create', App\Models\Employee::class)
                    <a class="btn btn--primary" href="{{ route('employees.create') }}">افزودن کارمند</a>
                @endcan
            </div>
        </div>
    @endif

    @if ($recentAudit->isNotEmpty())
        <section class="card" aria-labelledby="audit-title">
            <div class="section-head">
                <h2 id="audit-title">آخرین رویدادهای حساس</h2>
                <a href="{{ route('audit.index') }}">همهٔ رویدادها</a>
            </div>
            <div class="table-wrap">
                <table class="data-table">
                    <thead>
                        <tr>
                            <th scope="col">زمان</th>
                            <th scope="col">رویداد</th>
                            <th scope="col">کاربر</th>
                        </tr>
                    </thead>
                    <tbody>
                        @foreach ($recentAudit as $log)
                            <tr>
                                <td class="ltr">{{ \App\Support\Jalali::dateTime($log->created_at) }}</td>
                                <td>{{ $log->action }}</td>
                                <td>{{ $log->user_id === auth()->id() ? 'شما' : 'کاربر #'.$log->user_id }}</td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
        </section>
    @endif
@endsection
