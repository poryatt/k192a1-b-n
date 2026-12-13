@extends('layouts.app')

@section('title', 'گزارش رویدادها — کابین')

@section('content')
    <div class="page-header">
        <div class="page-header__text">
            <h1>گزارش رویدادها</h1>
            <p class="page-header__description">
                این گزارش فقط خواندنی است. ویرایش و حذف رویدادها در برنامه وجود ندارد.
            </p>
        </div>
    </div>

    <form method="GET" action="{{ route('audit.index') }}" class="filter-bar">
        <div class="field field--grow">
            <label class="field__label" for="action">نوع رویداد</label>
            <select id="action" name="action" class="select">
                <option value="">همه</option>
                @foreach ($actions as $item)
                    <option value="{{ $item }}" @selected($action === $item)>{{ $item }}</option>
                @endforeach
            </select>
        </div>
        <button type="submit" class="btn btn--secondary">اعمال فیلتر</button>
        @if ($action !== '')
            <a class="btn btn--ghost" href="{{ route('audit.index') }}">پاک کردن</a>
        @endif
    </form>

    @if ($logs->isEmpty())
        <div class="empty-state">
            <span class="empty-state__icon"><x-icon name="activity" :size="22" /></span>
            <h2>رویدادی ثبت نشده است</h2>
            <p>با ایجاد یا ویرایش پرونده، رویدادها به‌صورت خودکار ثبت می‌شوند.</p>
        </div>
    @else
        <div class="table-surface">
            <div class="table-toolbar">
                <span class="table-toolbar__title">
                    <x-icon name="activity" :size="16" />
                    رویدادهای ثبت‌شده
                    <span class="count-pill">{{ $logs->total() }}</span>
                </span>
                <span class="card__meta">فقط-افزودنی · قابل ویرایش نیست</span>
            </div>

            <div class="table-wrap">
                <table class="data-table">
                    <caption class="visually-hidden">گزارش رویدادهای حساس شرکت</caption>
                    <thead>
                        <tr>
                            <th scope="col">زمان</th>
                            <th scope="col">رویداد</th>
                            <th scope="col">موجودیت</th>
                            <th scope="col">کاربر</th>
                            <th scope="col">جزئیات</th>
                        </tr>
                    </thead>
                    <tbody>
                        @foreach ($logs as $log)
                            <tr>
                                <td class="ltr" data-label="زمان">{{ \App\Support\Jalali::dateTime($log->created_at) }}</td>
                                <td data-label="رویداد"><span class="ltr">{{ $log->action }}</span></td>
                                <td class="ltr" data-label="موجودیت">{{ class_basename($log->entity_type) }}#{{ $log->entity_id ?? '—' }}</td>
                                <td data-label="کاربر">{{ $log->user_id ?? '—' }}</td>
                                <td data-label="جزئیات">
                                    @if ($log->before_json || $log->after_json)
                                        <details class="inline-edit">
                                            <summary>نمایش تغییر</summary>
                                            @if ($log->before_json)
                                                <p class="field__hint">قبل:</p>
                                                <pre class="json-view" dir="ltr">{{ json_encode($log->before_json, JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE) }}</pre>
                                            @endif
                                            @if ($log->after_json)
                                                <p class="field__hint">بعد:</p>
                                                <pre class="json-view" dir="ltr">{{ json_encode($log->after_json, JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE) }}</pre>
                                            @endif
                                        </details>
                                    @else
                                        <span class="muted">—</span>
                                    @endif
                                </td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>

            <div class="table-footer">
                @include('partials.pagination', ['paginator' => $logs])
            </div>
        </div>
    @endif
@endsection
