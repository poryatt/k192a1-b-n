@extends('layouts.app')

@section('title', 'ویرایش درخواست مرخصی — کابین حقوق و بیمه ۱۴۰۵')

@section('content')
    @php
        $startsOnDisplay = old(
            'starts_on',
            \App\Support\Jalali::toPersianDigits((string) \App\Support\Jalali::date($entry->starts_on)),
        );
        $endsOnDisplay = old(
            'ends_on',
            \App\Support\Jalali::toPersianDigits((string) \App\Support\Jalali::date($entry->ends_on)),
        );
    @endphp

    <nav class="breadcrumb" aria-label="مسیر صفحه">
        <a href="{{ route('leave.index') }}">مرخصی‌ها</a>
        <x-icon name="chevron-left" :size="14" />
        <span aria-current="page">ویرایش درخواست مرخصی</span>
    </nav>

    <div class="page-header">
        <div class="page-header__text">
            <h1>ویرایش درخواست مرخصی</h1>
            <p class="page-header__description">
                فقط درخواست‌های در انتظار تأیید قابل ویرایش هستند. با تغییر بازهٔ تاریخ، تعداد روزهای کاری دوباره
                از هفتهٔ کاری و تعطیلی‌های شرکت محاسبه می‌شود.
            </p>
        </div>
        <div class="page-header__actions">
            <a class="btn btn--secondary" href="{{ route('leave.index') }}">
                <x-icon name="arrow-left" :size="16" />
                بازگشت به فهرست
            </a>
        </div>
    </div>

    @include('partials.errors', ['linkFields' => true])

    <div class="form-layout">
        <form method="POST" action="{{ route('leave.entries.update', $entry) }}" class="card">
            @csrf
            @method('PUT')

            <div class="card__body form">
                <fieldset class="form-section">
                    <legend class="form-section__title">مشخصات درخواست</legend>

                    <div class="form-grid form-grid--2">
                        <div class="field">
                            <span class="field__label">کارمند</span>
                            <p class="cell-primary__title">{{ $entry->employee?->full_name ?? '—' }}</p>
                        </div>

                        <div class="field">
                            <label class="field__label" for="leave_type_id">نوع مرخصی <span class="required-mark" aria-hidden="true">*</span></label>
                            <select
                                id="leave_type_id"
                                name="leave_type_id"
                                class="select @error('leave_type_id') is-invalid @enderror"
                                required
                                @error('leave_type_id') aria-invalid="true" aria-describedby="leave_type_id-error" @enderror
                            >
                                @foreach ($leaveTypes as $leaveType)
                                    <option value="{{ $leaveType->id }}" @selected((string) old('leave_type_id', $entry->leave_type_id) === (string) $leaveType->id)>{{ $leaveType->name_fa }}</option>
                                @endforeach
                            </select>
                            @error('leave_type_id')
                                <p class="field__error" id="leave_type_id-error"><x-icon name="alert" :size="14" /><span>{{ $message }}</span></p>
                            @enderror
                        </div>
                    </div>

                    <div class="form-grid form-grid--2">
                        <div class="field">
                            <label class="field__label" for="starts_on">تاریخ شروع (شمسی) <span class="required-mark" aria-hidden="true">*</span></label>
                            <input
                                id="starts_on"
                                name="starts_on"
                                class="input ltr @error('starts_on') is-invalid @enderror"
                                type="text"
                                inputmode="numeric"
                                dir="ltr"
                                placeholder="۱۴۰۴/۱۰/۱۵"
                                value="{{ $startsOnDisplay }}"
                                required
                                @error('starts_on') aria-invalid="true" aria-describedby="starts_on-error" @enderror
                            >
                            @error('starts_on')
                                <p class="field__error" id="starts_on-error"><x-icon name="alert" :size="14" /><span>{{ $message }}</span></p>
                            @enderror
                        </div>

                        <div class="field">
                            <label class="field__label" for="ends_on">تاریخ پایان (شمسی) <span class="required-mark" aria-hidden="true">*</span></label>
                            <input
                                id="ends_on"
                                name="ends_on"
                                class="input ltr @error('ends_on') is-invalid @enderror"
                                type="text"
                                inputmode="numeric"
                                dir="ltr"
                                placeholder="۱۴۰۴/۱۰/۱۶"
                                value="{{ $endsOnDisplay }}"
                                required
                                @error('ends_on') aria-invalid="true" aria-describedby="ends_on-error" @enderror
                            >
                            @error('ends_on')
                                <p class="field__error" id="ends_on-error"><x-icon name="alert" :size="14" /><span>{{ $message }}</span></p>
                            @enderror
                        </div>
                    </div>

                    <div class="field">
                        <label class="field__label" for="reason">توضیح (اختیاری)</label>
                        <textarea
                            id="reason"
                            name="reason"
                            class="textarea @error('reason') is-invalid @enderror"
                            rows="3"
                            maxlength="1000"
                            @error('reason') aria-invalid="true" aria-describedby="reason-error" @enderror
                        >{{ old('reason', $entry->reason) }}</textarea>
                        @error('reason')
                            <p class="field__error" id="reason-error"><x-icon name="alert" :size="14" /><span>{{ $message }}</span></p>
                        @enderror
                    </div>
                </fieldset>

                <div class="form-actions">
                    <button type="submit" class="btn btn--primary">
                        <x-icon name="check" :size="16" />
                        ذخیرهٔ تغییرات
                    </button>
                    <a class="btn btn--secondary" href="{{ route('leave.index') }}">انصراف</a>
                </div>
            </div>
        </form>
    </div>
@endsection
