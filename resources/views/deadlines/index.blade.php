@extends('layouts.app')

@section('title', 'مهلت‌های قانونی و اعلان‌ها — کابین حقوق و بیمه ۱۴۰۵')

@section('content')
    <div class="page-header">
        <div class="page-header__text">
            <h1>مهلت‌های قانونی</h1>
        </div>
    </div>

    <div class="alert alert--warning" role="note">
        <span class="alert__icon"><x-icon name="alert" :size="18" /></span>
        <span class="alert__content">
            <span class="alert__title">قواعد جریمه تأییدنشده — مبلغی محاسبه نمی‌شود.</span>
            <span class="alert__body">مهلت‌ها فقط از بستهٔ قواعد تأییدشده و تاریخ‌های مؤثر ساخته می‌شوند و هیچ تاریخ یا مبلغ قانونی در کد ثابت نشده است.</span>
        </span>
    </div>

    @include('partials.errors')

    @if ($canManage)
        <section class="card" aria-labelledby="deadline-sync-title">
            <div class="card__header">
                <h2 class="card__title" id="deadline-sync-title">همگام‌سازی مهلت‌های قانونی</h2>
            </div>
            <div class="card__body">
                <form method="POST" action="{{ route('deadlines.sync') }}" class="stack--sm">
                    @csrf
                    <div class="field">
                        <label class="field__label" for="pay_period_id">دورهٔ کارکرد (اختیاری)</label>
                        <select id="pay_period_id" name="pay_period_id" class="select">
                            <option value="">—</option>
                            @foreach ($periods as $period)
                                <option value="{{ $period->id }}">{{ $period->label() }}</option>
                            @endforeach
                        </select>
                    </div>
                    <button type="submit" class="btn btn--primary">همگام‌سازی مهلت‌ها</button>
                </form>
            </div>
        </section>
    @endif

    @if ($pending->isEmpty() && $completed->isEmpty())
        <div class="empty-state empty-state--flush">
            <span class="empty-state__icon"><x-icon name="calendar" :size="22" /></span>
            <p>مهلت قانونی ثبت‌شده‌ای وجود ندارد.</p>
        </div>
    @else
        @foreach (['مهلت‌های در انتظار' => $pending, 'مهلت‌های تکمیل‌شده' => $completed] as $heading => $rows)
            @if ($rows->isNotEmpty())
                <section class="table-surface">
                    <div class="table-toolbar">
                        <h2 class="table-toolbar__title">{{ $heading }}</h2>
                    </div>
                    <div class="table-wrap">
                        <table class="data-table" role="table">
                            <caption class="visually-hidden">{{ $heading }}</caption>
                            <thead>
                                <tr role="row">
                                    @foreach (['نوع مهلت', 'دورهٔ کارکرد', 'تاریخ سررسید', 'وضعیت', 'یادداشت جریمه', 'عملیات'] as $column)
                                        <th scope="col" role="columnheader">{{ $column }}</th>
                                    @endforeach
                                </tr>
                            </thead>
                            <tbody>
                                @foreach ($rows as $occurrence)
                                    <tr role="row">
                                        <td role="cell"><span class="cell-label">نوع مهلت</span><span>{{ $occurrence->label_fa }}</span></td>
                                        <td role="cell"><span class="cell-label">دورهٔ کارکرد</span><span>{{ $occurrence->payPeriod?->label() ?? '—' }}</span></td>
                                        <td role="cell"><span class="cell-label">تاریخ سررسید</span><span><x-fa-num :value="\App\Support\Jalali::date($occurrence->due_date)" /></span></td>
                                        <td role="cell">
                                            <span class="cell-label">وضعیت</span>
                                            <span class="badge">{{ $occurrence->status === 'completed' ? 'تکمیل‌شده' : ($occurrence->isOverdue() ? 'گذشته از سررسید' : 'در انتظار') }}</span>
                                        </td>
                                        <td role="cell"><span class="cell-label">یادداشت جریمه</span><span>مبلغی محاسبه نمی‌شود — قواعد تأییدنشده</span></td>
                                        <td role="cell" class="table-actions-cell">
                                            <span class="cell-label">عملیات</span>
                                            @if ($canManage && $occurrence->status === 'pending')
                                                <form method="POST" action="{{ route('deadlines.complete', $occurrence->id) }}" class="stack--sm">
                                                    @csrf
                                                    <label class="field__label" for="completion_note_{{ $occurrence->id }}">یادداشت تکمیل (اختیاری)</label>
                                                    <textarea id="completion_note_{{ $occurrence->id }}" name="completion_note" class="textarea" maxlength="255" rows="2"></textarea>
                                                    <button type="submit" class="btn btn--secondary">تکمیل مهلت</button>
                                                </form>
                                            @else
                                                <span>{{ $occurrence->completion_note ?? '—' }}</span>
                                            @endif
                                        </td>
                                    </tr>
                                @endforeach
                            </tbody>
                        </table>
                    </div>
                </section>
            @endif
        @endforeach
    @endif

    <section class="card" aria-labelledby="notifications-title">
        <div class="card__header">
            <h2 class="card__title" id="notifications-title">اعلان‌های من</h2>
        </div>
        <div class="card__body">
            @if ($notifications->isEmpty())
                <p>اعلان خوانده‌نشده‌ای ندارید.</p>
            @else
                <ul>
                    @foreach ($notifications as $notification)
                        <li>
                            <strong>{{ $notification->title_fa }}</strong>
                            <p>{{ $notification->body_fa }}</p>
                            <time datetime="{{ $notification->created_at->toIso8601String() }}">
                                <x-fa-num :value="\App\Support\Jalali::dateTime($notification->created_at, $timezone)" />
                            </time>
                            @if ($notification->read_at === null)
                                <span class="badge">خوانده‌نشده</span>
                                <form method="POST" action="{{ route('notifications.read', $notification->id) }}">
                                    @csrf
                                    <button type="submit" class="btn btn--secondary">خواندن</button>
                                </form>
                            @else
                                <span>خوانده‌شده</span>
                            @endif
                        </li>
                    @endforeach
                </ul>
            @endif
        </div>
    </section>
@endsection
