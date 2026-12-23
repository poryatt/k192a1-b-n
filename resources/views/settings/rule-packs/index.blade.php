@extends('layouts.app')

@section('title', 'بسته‌های قواعد — کابین')

@section('content')
    <div class="page-header">
        <div class="page-header__text">
            <h1>بسته‌های قواعد</h1>
            <p class="page-header__description">
                تعریف و تأیید بسته‌های قواعد مؤثر بر محاسبات. مقادیر نمونه ساختگی‌اند و هیچ نرخ یا سقف قانونی را تأیید نمی‌کنند.
            </p>
        </div>
        <div class="page-header__actions">
            @can('create', \App\Models\RulePack::class)
                <a class="btn btn--primary" href="{{ route('settings.rule-packs.create') }}">
                    <x-icon name="plus" :size="18" />
                    افزودن بستهٔ قواعد
                </a>
            @endcan
        </div>
    </div>

    @include('partials.errors')

    @if ($rulePacks->isEmpty())
        <div class="empty-state">
            <span class="empty-state__icon"><x-icon name="file" :size="22" /></span>
            <h2>هنوز بستهٔ قواعدی ثبت نشده است</h2>
            <p>برای شروع، پیش‌نویس بستهٔ قواعد را با تاریخ اعتبار و مقادیر نمونه ایجاد کنید.</p>
            @can('create', \App\Models\RulePack::class)
                <div class="empty-state__actions">
                    <a class="btn btn--secondary" href="{{ route('settings.rule-packs.create') }}">افزودن بستهٔ قواعد</a>
                </div>
            @endcan
        </div>
    @else
        <div class="table-wrap">
            <table class="data-table" role="table">
                <caption class="visually-hidden">بسته‌های قواعد</caption>
                <thead>
                    <tr role="row">
                        <th scope="col" role="columnheader">عنوان</th>
                        <th scope="col" role="columnheader">کد</th>
                        <th scope="col" role="columnheader">دامنه</th>
                        <th scope="col" role="columnheader">اعتبار</th>
                        <th scope="col" role="columnheader">وضعیت</th>
                        <th scope="col" role="columnheader">ساختگی</th>
                        <th scope="col" role="columnheader">مقادیر</th>
                        <th scope="col" role="columnheader">اثر انگشت</th>
                        <th scope="col" role="columnheader">عملیات</th>
                    </tr>
                </thead>
                <tbody>
                    @foreach ($rulePacks as $rulePack)
                        @php
                            $isOwn = $rulePack->company_id !== null
                                && (int) $rulePack->company_id === (int) auth()->user()->company_id;
                            $statusLabels = [
                                'draft' => 'پیش‌نویس',
                                'approved' => 'تأییدشده',
                                'retired' => 'بازنشسته',
                            ];
                            $checksum = (string) ($rulePack->checksum ?? '');
                        @endphp
                        <tr role="row">
                            <td role="cell">
                                <span class="cell-label">عنوان</span>
                                <span>{{ $rulePack->title_fa }}</span>
                            </td>
                            <td role="cell">
                                <span class="cell-label">کد</span>
                                <span class="ltr">{{ $rulePack->code }}</span>
                            </td>
                            <td role="cell">
                                <span class="cell-label">دامنه</span>
                                <span>{{ $rulePack->company_id === null ? 'عمومی' : 'شرکت' }}</span>
                            </td>
                            <td role="cell">
                                <span class="cell-label">اعتبار</span>
                                <span>
                                    از <x-fa-num :value="\App\Support\Jalali::date($rulePack->effective_from) ?? '—'" />
                                    @if ($rulePack->effective_to !== null)
                                        تا <x-fa-num :value="\App\Support\Jalali::date($rulePack->effective_to) ?? '—'" />
                                    @else
                                        (بدون پایان)
                                    @endif
                                </span>
                            </td>
                            <td role="cell">
                                <span class="cell-label">وضعیت</span>
                                <span>{{ $statusLabels[$rulePack->status] ?? $rulePack->status }}</span>
                            </td>
                            <td role="cell">
                                <span class="cell-label">ساختگی</span>
                                <span>{{ $rulePack->is_synthetic ? 'بله' : 'خیر' }}</span>
                            </td>
                            <td role="cell">
                                <span class="cell-label">مقادیر</span>
                                <span><x-fa-num :value="$rulePack->values_count" /></span>
                            </td>
                            <td role="cell">
                                <span class="cell-label">اثر انگشت</span>
                                <span class="ltr" title="{{ $checksum }}">
                                    {{ $checksum !== '' ? substr($checksum, 0, 12).'…' : '—' }}
                                </span>
                            </td>
                            <td role="cell" class="table-actions-cell">
                                <span class="cell-label">عملیات</span>
                                <span class="table-actions">
                                    @if ($rulePack->company_id === null)
                                        <span>عمومی — فقط خواندنی</span>
                                    @elseif ($rulePack->status === 'approved')
                                        <span>تأییدشده — غیرقابل تغییر</span>
                                    @elseif ($rulePack->status === 'retired')
                                        <span>بازنشسته — غیرقابل تغییر</span>
                                    @elseif ($isOwn)
                                        @can('update', $rulePack)
                                            <a class="text-link" href="{{ route('settings.rule-packs.edit', $rulePack) }}">ویرایش</a>
                                        @endcan
                                        @can('delete', $rulePack)
                                            <form
                                                method="POST"
                                                action="{{ route('settings.rule-packs.destroy', $rulePack) }}"
                                                @submit="if (!window.confirm(@js('پیش‌نویس بستهٔ «'.$rulePack->title_fa.'» حذف شود؟'))) $event.preventDefault()"
                                            >
                                                @csrf
                                                @method('DELETE')
                                                <button type="submit" class="text-link">حذف پیش‌نویس</button>
                                            </form>
                                        @endcan
                                        @can('approve', $rulePack)
                                            <form
                                                method="POST"
                                                action="{{ route('settings.rule-packs.approve', $rulePack) }}"
                                                @submit="if (!window.confirm(@js('بستهٔ قواعد «'.$rulePack->title_fa.'» تأیید شود؟ پس از تأیید قابل تغییر نیست.'))) $event.preventDefault()"
                                            >
                                                @csrf
                                                <button type="submit" class="btn btn--secondary btn--sm">تأیید بسته</button>
                                            </form>
                                        @endcan
                                    @endif
                                </span>
                            </td>
                        </tr>
                    @endforeach
                </tbody>
            </table>
        </div>
    @endif
@endsection
