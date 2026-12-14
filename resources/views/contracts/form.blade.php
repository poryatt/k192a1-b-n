@extends('layouts.app')

@section('title', $contract->exists ? 'ویرایش قرارداد — کابین' : 'افزودن قرارداد — کابین')

@section('content')
    @php
        $isEdit = $contract->exists;
        $action = $isEdit ? route('contracts.update', $contract) : route('contracts.store', $employee);
    @endphp

    <nav class="breadcrumb" aria-label="مسیر صفحه">
        <a href="{{ route('employees.index') }}">کارمندان</a>
        <x-icon name="chevron-left" :size="14" />
        <a href="{{ route('employees.show', $employee) }}">{{ $employee->full_name }}</a>
        <x-icon name="chevron-left" :size="14" />
        <span aria-current="page">{{ $isEdit ? 'ویرایش قرارداد' : 'افزودن قرارداد' }}</span>
    </nav>

    <div class="page-header">
        <div class="page-header__text">
            <h1>{{ $isEdit ? 'ویرایش قرارداد '.$contract->contract_no : 'افزودن قرارداد برای '.$employee->full_name }}</h1>
            <p class="page-header__description">
                قرارداد با تاریخ شروع و پایان ثبت می‌شود. برای هر کارمند در یک زمان فقط یک قرارداد فعال مجاز است و هم‌پوشانی حتی یک روزه رد می‌شود.
            </p>
        </div>
    </div>

    @include('partials.errors', ['linkFields' => true])

    <div class="form-layout">
        <form method="POST" action="{{ $action }}" class="card" novalidate>
            @csrf
            @if ($isEdit)
                @method('PUT')
            @endif

            <div class="card__body form">
                <fieldset class="form-section">
                    <legend class="form-section__title">مشخصات قرارداد</legend>

                    <div class="form-grid form-grid--2">
                        <div class="field">
                            <label class="field__label" for="contract_no">شمارهٔ قرارداد <span class="required-mark" aria-hidden="true">*</span></label>
                            <input
                                id="contract_no"
                                name="contract_no"
                                class="input ltr @error('contract_no') is-invalid @enderror"
                                value="{{ old('contract_no', $contract->contract_no) }}"
                                required
                                @error('contract_no') aria-invalid="true" aria-describedby="contract_no-error" @enderror
                            >
                            @error('contract_no')
                                <p class="field__error" id="contract_no-error">
                                    <x-icon name="alert" :size="14" />
                                    <span>{{ $message }}</span>
                                </p>
                            @enderror
                        </div>

                        <div class="field">
                            <label class="field__label" for="type">نوع قرارداد <span class="required-mark" aria-hidden="true">*</span></label>
                            <select id="type" name="type" class="select @error('type') is-invalid @enderror" required @error('type') aria-invalid="true" aria-describedby="type-error" @enderror>
                                @foreach (\App\Models\Contract::TYPE_LABELS as $value => $label)
                                    <option value="{{ $value }}" @selected(old('type', $contract->type ?: 'permanent') === $value)>{{ $label }}</option>
                                @endforeach
                            </select>
                            @error('type')
                                <p class="field__error" id="type-error"><x-icon name="alert" :size="14" /><span>{{ $message }}</span></p>
                            @enderror
                        </div>
                    </div>

                    <div class="form-grid form-grid--2">
                        <div class="field">
                            <label class="field__label" for="start_date">تاریخ شروع (میلادی) <span class="required-mark" aria-hidden="true">*</span></label>
                            <x-date-preview name="start_date" :value="old('start_date', $contract->start_date?->format('Y-m-d'))">
                                <input
                                    id="start_date"
                                    name="start_date"
                                    type="date"
                                    class="input ltr @error('start_date') is-invalid @enderror"
                                    value="{{ old('start_date', $contract->start_date?->format('Y-m-d')) }}"
                                    required
                                    @input="iso = $event.target.value"
                                    @error('start_date') aria-invalid="true" aria-describedby="start_date-error" @enderror
                                >
                            </x-date-preview>
                            @error('start_date')
                                <p class="field__error" id="start_date-error"><x-icon name="alert" :size="14" /><span>{{ $message }}</span></p>
                            @enderror
                        </div>

                        <div class="field">
                            <label class="field__label" for="end_date">تاریخ پایان (میلادی)</label>
                            <x-date-preview name="end_date" :value="old('end_date', $contract->end_date?->format('Y-m-d'))">
                                <input
                                    id="end_date"
                                    name="end_date"
                                    type="date"
                                    class="input ltr @error('end_date') is-invalid @enderror"
                                    value="{{ old('end_date', $contract->end_date?->format('Y-m-d')) }}"
                                    @input="iso = $event.target.value"
                                    @error('end_date') aria-invalid="true" aria-describedby="end_date-error" @enderror
                                >
                            </x-date-preview>
                            <p class="field__hint">برای قرارداد دائم یا بدون پایان مشخص، خالی بگذارید.</p>
                            @error('end_date')
                                <p class="field__error" id="end_date-error"><x-icon name="alert" :size="14" /><span>{{ $message }}</span></p>
                            @enderror
                        </div>
                    </div>
                </fieldset>

                <fieldset class="form-section">
                    <legend class="form-section__title">مزد و وضعیت</legend>

                    <div class="form-grid form-grid--2">
                        @if ($isEdit)
                            <div class="field">
                                <span class="field__label">مزد پایهٔ جاری</span>
                                <p class="fact__value">
                                    <x-fa-num :value="number_format($contract->baseSalaryOn())" />
                                    ریال
                                </p>
                                <p class="field__hint">
                                    مزد پایه از این فرم تغییر نمی‌کند. برای ثبت تغییر مزد با دلیل و تأییدکننده از صفحهٔ قرارداد استفاده کنید.
                                </p>
                            </div>
                        @else
                            <div class="field">
                                <label class="field__label" for="base_salary_rial">مزد پایهٔ قرارداد (ریال) <span class="required-mark" aria-hidden="true">*</span></label>
                                <input
                                    id="base_salary_rial"
                                    name="base_salary_rial"
                                    type="number"
                                    inputmode="numeric"
                                    min="0"
                                    step="1"
                                    class="input ltr @error('base_salary_rial') is-invalid @enderror"
                                    value="{{ old('base_salary_rial', $contract->base_salary_rial) }}"
                                    required
                                    @error('base_salary_rial') aria-invalid="true" aria-describedby="base_salary_rial-error" @enderror
                                >
                                <p class="field__hint">فقط عدد صحیح به ریال؛ اعشار پذیرفته نمی‌شود.</p>
                                @error('base_salary_rial')
                                    <p class="field__error" id="base_salary_rial-error"><x-icon name="alert" :size="14" /><span>{{ $message }}</span></p>
                                @enderror
                            </div>
                        @endif

                        <div class="field">
                            <label class="field__label" for="status">وضعیت <span class="required-mark" aria-hidden="true">*</span></label>
                            <select id="status" name="status" class="select @error('status') is-invalid @enderror" required>
                                @foreach (['active' => 'فعال', 'draft' => 'پیش‌نویس', 'ended' => 'پایان‌یافته', 'cancelled' => 'لغوشده'] as $value => $label)
                                    <option value="{{ $value }}" @selected(old('status', $contract->status ?: 'active') === $value)>{{ $label }}</option>
                                @endforeach
                            </select>
                            <p class="field__hint">قرارداد لغوشده در بررسی هم‌پوشانی نادیده گرفته می‌شود.</p>
                            @error('status')
                                <p class="field__error"><x-icon name="alert" :size="14" /><span>{{ $message }}</span></p>
                            @enderror
                        </div>
                    </div>

                    <div class="form-grid form-grid--2">
                        <div class="field">
                            <label class="field__label" for="signed_at">تاریخ امضا (میلادی)</label>
                            <x-date-preview name="signed_at" :value="old('signed_at', $contract->signed_at?->format('Y-m-d'))">
                                <input
                                    id="signed_at"
                                    name="signed_at"
                                    type="date"
                                    class="input ltr @error('signed_at') is-invalid @enderror"
                                    value="{{ old('signed_at', $contract->signed_at?->format('Y-m-d')) }}"
                                    @input="iso = $event.target.value"
                                >
                            </x-date-preview>
                            @error('signed_at')
                                <p class="field__error"><x-icon name="alert" :size="14" /><span>{{ $message }}</span></p>
                            @enderror
                        </div>
                    </div>
                </fieldset>
            </div>

            <div class="card__footer">
                <div class="form-actions form-actions--flush">
                    <button type="submit" class="btn btn--primary" data-busy-label="در حال ذخیره…">
                        <x-icon name="check" :size="18" />
                        {{ $isEdit ? 'ذخیرهٔ تغییرات' : 'ثبت قرارداد' }}
                    </button>
                    <a class="btn btn--ghost" href="{{ $isEdit ? route('contracts.show', $contract) : route('employees.show', $employee) }}">انصراف</a>
                </div>
            </div>
        </form>

        <aside class="form-aside">
            <section class="card" aria-labelledby="contract-rules-title">
                <div class="card__header">
                    <h2 class="card__title" id="contract-rules-title">
                        <x-icon name="info" :size="18" />
                        قواعد این بخش
                    </h2>
                </div>
                <div class="card__body">
                    <p class="field__hint">
                        این نمونهٔ غیرتولیدی است. هیچ نرخ قانونی، سقف بیمه یا مبلغ مزایای قانونی در این صفحه پیش‌فرض نشده است؛ مقادیر باید از قرارداد و مستندات واقعی شرکت وارد شوند.
                    </p>
                    <p class="field__hint">
                        مزد به ریال و به‌صورت عدد صحیح ذخیره می‌شود. تغییرات آیندهٔ مزد از مسیر «ثبت تغییر مزد» با تاریخ اثر، دلیل و تأییدکننده انجام می‌شود تا سوابق قبلی تغییر نکند.
                    </p>
                </div>
            </section>
        </aside>
    </div>
@endsection
