@extends('layouts.app')

@section('title', 'گزارش رویدادها — کابین')

@section('content')
    @php
        $auditMap = require resource_path('views/partials/audit-map.php');
        $auditActions = $auditMap['actions'];
        $auditEntities = $auditMap['entities'];
        $auditFields = $auditMap['fields'];
        $auditSensitive = $auditMap['sensitive'];
    @endphp

    <div class="page-header">
        <div class="page-header__text">
            <h1>گزارش رویدادها</h1>
            <p class="page-header__description">
                این گزارش فقط خواندنی است. ویرایش و حذف رویدادها در برنامه وجود ندارد.
            </p>
        </div>
    </div>

    <form method="GET" action="{{ route('audit.index') }}" class="filter-bar" role="search">
        <div class="field field--grow">
            <label class="field__label" for="action">نوع رویداد</label>
            <select id="action" name="action" class="select">
                <option value="">همه</option>
                @foreach ($actions as $item)
                    <option value="{{ $item }}" @selected($action === $item)>{{ $auditActions[$item] ?? $item }}</option>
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
            @if ($action !== '')
                <span class="empty-state__icon"><x-icon name="search" :size="22" /></span>
                <h2>رویدادی با این نوع یافت نشد</h2>
                <p>فیلتر را پاک کنید یا نوع رویداد دیگری انتخاب کنید.</p>
                <div class="empty-state__actions">
                    <a class="btn btn--secondary" href="{{ route('audit.index') }}">پاک کردن فیلتر</a>
                </div>
            @else
                <span class="empty-state__icon"><x-icon name="activity" :size="22" /></span>
                <h2>رویدادی ثبت نشده است</h2>
                <p>با ایجاد یا ویرایش پرونده، رویدادها به‌صورت خودکار ثبت می‌شوند.</p>
            @endif
        </div>
    @else
        <div class="table-surface">
            <div class="table-toolbar">
                <h2 class="table-toolbar__title" id="audit-table-title">
                    <x-icon name="activity" :size="16" />
                    رویدادهای ثبت‌شده
                    <span class="count-pill"><x-fa-num :value="$logs->total()" /></span>
                </h2>
                <span class="card__meta">فقط-افزودنی · قابل ویرایش نیست</span>
            </div>

            <div class="table-wrap">
                <table class="data-table" role="table">
                    <caption class="visually-hidden">گزارش رویدادهای حساس شرکت</caption>
                    <thead>
                        <tr role="row">
                            <th scope="col" role="columnheader">زمان</th>
                            <th scope="col" role="columnheader">رویداد</th>
                            <th scope="col" role="columnheader">موجودیت</th>
                            <th scope="col" role="columnheader">کاربر</th>
                            <th scope="col" role="columnheader">جزئیات</th>
                        </tr>
                    </thead>
                    <tbody x-data="{
                        open: null,
                        openDetail(id) {
                            this.open = this.open === id ? null : id;
                            if (this.open !== id) return;
                            var self = this;
                            var tries = 0;
                            var attempt = function () {
                                var el = self.$refs['detail-' + id];
                                if (el) {
                                    el.focus();
                                    if (document.activeElement === el) return;
                                }
                                if (tries++ < 6) requestAnimationFrame(attempt);
                            };
                            requestAnimationFrame(attempt);
                        },
                        closeDetail(id) {
                            this.open = null;
                            var self = this;
                            self.$nextTick(function () {
                                var trigger = self.$refs['trigger-' + id];
                                if (trigger) trigger.focus();
                            });
                        }
                    }">
                        @foreach ($logs as $log)
                            <tr role="row">
                                <td role="cell" class="cell-time">
                                    <span class="cell-label">زمان</span>
                                    <span class="audit-time">
                                        <time datetime="{{ $log->created_at->toIso8601String() }}">
                                            <x-fa-num :value="\App\Support\Jalali::dateTime($log->created_at)" />
                                        </time>
                                    </span>
                                </td>
                                <td role="cell">
                                    <span class="cell-label">رویداد</span>
                                    <x-audit-action :action="$log->action" :label="$auditActions[$log->action] ?? null" />
                                </td>
                                <td role="cell">
                                    <span class="cell-label">موجودیت</span>
                                    <x-audit-entity :type="$log->entity_type" :id="$log->entity_id" :label="$auditEntities[class_basename($log->entity_type)] ?? null" />
                                </td>
                                <td role="cell">
                                    <span class="cell-label">کاربر</span>
                                    @if ($log->user_id === auth()->id())
                                        <span>شما</span>
                                    @elseif ($log->user_id)
                                        <span title="نام کاربر در این نسخه نمایش داده نمی‌شود">کاربر #<x-fa-num :value="$log->user_id" /></span>
                                    @else
                                        <span>—</span>
                                    @endif
                                </td>
                                <td role="cell" class="table-actions-cell">
                                    <span class="cell-label">جزئیات</span>
                                    @if ($log->before_json || $log->after_json)
                                        <button
                                            type="button"
                                            class="text-link"
                                            x-ref="trigger-{{ $log->id }}"
                                            @click="openDetail({{ $log->id }})"
                                            :aria-expanded="open === {{ $log->id }} ? 'true' : 'false'"
                                            aria-controls="audit-detail-{{ $log->id }}"
                                        >نمایش تغییر</button>
                                    @else
                                        <span class="muted">—</span>
                                    @endif
                                </td>
                            </tr>
                            @if ($log->before_json || $log->after_json)
                                <tr
                                    x-show="open === {{ $log->id }}"
                                    x-cloak
                                    x-transition:enter="motion-fade-enter"
                                    x-transition:enter-start="motion-fade-enter-start"
                                    x-transition:enter-end="motion-fade-enter-end"
                                    x-transition:leave="motion-fade-leave"
                                    x-transition:leave-start="motion-fade-leave-start"
                                    x-transition:leave-end="motion-fade-leave-end"
                                    id="audit-detail-{{ $log->id }}"
                                    role="row"
                                >
                                    <td colspan="5" role="cell">
                                        <div class="record-editor" tabindex="-1" x-ref="detail-{{ $log->id }}">
                                            <div class="record-editor__head">
                                                <h3 class="record-editor__title">جزئیات تغییر — {{ $auditActions[$log->action] ?? $log->action }}</h3>
                                                <button
                                                    type="button"
                                                    class="text-link"
                                                    @click="closeDetail({{ $log->id }})"
                                                >بستن</button>
                                            </div>

                                            <x-audit-diff
                                                :before="$log->before_json"
                                                :after="$log->after_json"
                                                :fields="$auditFields"
                                                :sensitive="$auditSensitive"
                                            />

                                            <details class="json-disclosure">
                                                <summary>نمایش دادهٔ خام</summary>
                                                @if ($log->before_json)
                                                    <p class="field__hint">قبل:</p>
                                                    <pre class="json-view" dir="ltr">{{ json_encode($log->before_json, JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE) }}</pre>
                                                @endif
                                                @if ($log->after_json)
                                                    <p class="field__hint">بعد:</p>
                                                    <pre class="json-view" dir="ltr">{{ json_encode($log->after_json, JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE) }}</pre>
                                                @endif
                                            </details>
                                        </div>
                                    </td>
                                </tr>
                            @endif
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
