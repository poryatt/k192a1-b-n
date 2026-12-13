@extends('layouts.app')

@section('title', 'گزارش رویدادها — کابین')

@section('content')
    <div class="page-head">
        <p class="eyebrow">ردپای تغییرات</p>
        <h1>گزارش رویدادها</h1>
        <p class="lead">این گزارش فقط خواندنی است. ویرایش و حذف رویدادها در برنامه وجود ندارد.</p>
    </div>

    <form method="GET" action="{{ route('audit.index') }}" class="filter-bar">
        <div class="form-field form-field--grow">
            <label for="action">نوع رویداد</label>
            <select id="action" name="action">
                <option value="">همه</option>
                @foreach ($actions as $item)
                    <option value="{{ $item }}" @selected($action === $item)>{{ $item }}</option>
                @endforeach
            </select>
        </div>
        <button type="submit" class="btn btn--quiet">اعمال</button>
        @if ($action !== '')
            <a class="btn btn--quiet" href="{{ route('audit.index') }}">پاک کردن</a>
        @endif
    </form>

    @if ($logs->isEmpty())
        <div class="empty-state">
            <h2>رویدادی ثبت نشده است</h2>
            <p>با ایجاد یا ویرایش پرونده، رویدادها به‌صورت خودکار ثبت می‌شوند.</p>
        </div>
    @else
        <div class="table-wrap">
            <table class="data-table">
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
                            <td class="ltr">{{ \App\Support\Jalali::dateTime($log->created_at) }}</td>
                            <td>{{ $log->action }}</td>
                            <td class="ltr">{{ class_basename($log->entity_type) }}#{{ $log->entity_id ?? '—' }}</td>
                            <td>{{ $log->user_id ?? '—' }}</td>
                            <td>
                                @if ($log->before_json || $log->after_json)
                                    <details class="inline-edit">
                                        <summary>نمایش تغییر</summary>
                                        @if ($log->before_json)
                                            <p class="form-hint">قبل:</p>
                                            <pre class="json-view" dir="ltr">{{ json_encode($log->before_json, JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE) }}</pre>
                                        @endif
                                        @if ($log->after_json)
                                            <p class="form-hint">بعد:</p>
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

        @include('partials.pagination', ['paginator' => $logs])
    @endif
@endsection
