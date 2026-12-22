@extends('layouts.app')

@section('title', 'انواع مزایا — کابین')

@section('content')
    @php
        $canManage = auth()->user()->can('create', \App\Models\AllowanceType::class);
        $activeForm = old('_form');
        $isCreate = $activeForm === 'allowance-type.create';
        $openEdit = null;
        foreach ($allowanceTypes as $type) {
            if ($activeForm === 'allowance-type.update.'.$type->id) {
                $openEdit = $type->id;
            }
        }
    @endphp

    <div class="page-header">
        <div class="page-header__text">
            <h1>انواع مزایا</h1>
            <p class="page-header__description">
                تعریف انواع مزایا با مبنای محاسبه، مشمولیت مالیات و بیمه، تاریخ اعتبار و منبع. این تعریف‌ها دادهٔ ساختگی نمونه‌اند و هیچ نرخ یا سقف قانونی را پیش‌فرض نمی‌کنند.
            </p>
        </div>
    </div>

    @include('partials.errors', ['linkFields' => true, 'summaryNote' => $activeForm ? 'فرم فعال به‌صورت خودکار باز شده است.' : null])

    <section class="card" id="allowance-types" aria-labelledby="allowance-types-title" x-data="inlineEditor(@js($isCreate), @js($openEdit))">
        <div class="card__header">
            <h2 class="card__title" id="allowance-types-title">
                <x-icon name="file" :size="18" />
                فهرست انواع مزایا
                <span class="count-pill"><x-fa-num :value="$allowanceTypes->count()" /></span>
            </h2>
            @if ($canManage)
                <button
                    type="button"
                    class="btn btn--secondary btn--sm"
                    x-ref="addTrigger"
                    @click="openAdd()"
                    :aria-expanded="add ? 'true' : 'false'"
                    aria-controls="allowance-type-add-panel"
                >
                    <x-icon name="plus" :size="16" />
                    افزودن نوع مزایا
                </button>
            @endif
        </div>

        @if ($canManage)
            <div
                class="inline-add"
                id="allowance-type-add-panel"
                x-show="add"
                x-cloak
                x-transition:enter="motion-pop-enter"
                x-transition:enter-start="motion-pop-enter-start"
                x-transition:enter-end="motion-pop-enter-end"
                x-transition:leave="motion-pop-leave"
                x-transition:leave-start="motion-pop-leave-start"
                x-transition:leave-end="motion-pop-leave-end"
                x-ref="addPanel"
                @keydown.escape.stop="closeAdd()"
            >
                <div class="inline-add__body">
                    <form method="POST" action="{{ route('settings.allowance-types.store') }}" class="form form--compact">
                        @csrf
                        <input type="hidden" name="_form" value="allowance-type.create">
                        <div class="form-grid form-grid--2">
                            <div class="field">
                                <label class="field__label" for="new-type-name">نام <span class="required-mark" aria-hidden="true">*</span></label>
                                <input
                                    id="new-type-name"
                                    name="name"
                                    class="input @class(['is-invalid' => $isCreate && $errors->has('name')])"
                                    value="{{ $isCreate ? old('name') : '' }}"
                                    placeholder="مثال: حق مسکن قراردادی"
                                    required
                                >
                                @if ($isCreate && $errors->has('name'))
                                    <p class="field__error"><x-icon name="alert" :size="14" /><span>{{ $errors->first('name') }}</span></p>
                                @endif
                            </div>
                            <div class="field">
                                <label class="field__label" for="new-type-code">کد <span class="required-mark" aria-hidden="true">*</span></label>
                                <input
                                    id="new-type-code"
                                    name="code"
                                    class="input ltr @class(['is-invalid' => $isCreate && $errors->has('code')])"
                                    value="{{ $isCreate ? old('code') : '' }}"
                                    placeholder="HOUSE-CONTRACT"
                                    required
                                >
                                <p class="field__hint">کد و مبنای محاسبه پس از ایجاد قابل تغییر نیستند.</p>
                                @if ($isCreate && $errors->has('code'))
                                    <p class="field__error"><x-icon name="alert" :size="14" /><span>{{ $errors->first('code') }}</span></p>
                                @endif
                            </div>
                            <div class="field">
                                <label class="field__label" for="new-type-calc">مبنای محاسبه <span class="required-mark" aria-hidden="true">*</span></label>
                                <select id="new-type-calc" name="calc_type" class="select @class(['is-invalid' => $isCreate && $errors->has('calc_type')])" required>
                                    <option value="fixed" @selected($isCreate && old('calc_type') === 'fixed')>مبلغی (ریال)</option>
                                    <option value="percent" @selected($isCreate && old('calc_type') === 'percent')>درصدی</option>
                                </select>
                                @if ($isCreate && $errors->has('calc_type'))
                                    <p class="field__error"><x-icon name="alert" :size="14" /><span>{{ $errors->first('calc_type') }}</span></p>
                                @endif
                            </div>
                            <div class="field">
                                <label class="field__label" for="new-type-source">منبع یا یادداشت مستند</label>
                                <input
                                    id="new-type-source"
                                    name="source_note"
                                    class="input @class(['is-invalid' => $isCreate && $errors->has('source_note')])"
                                    value="{{ $isCreate ? old('source_note') : '' }}"
                                    placeholder="مثال: قرارداد داخلی، مصوبهٔ شرکت"
                                >
                                @if ($isCreate && $errors->has('source_note'))
                                    <p class="field__error"><x-icon name="alert" :size="14" /><span>{{ $errors->first('source_note') }}</span></p>
                                @endif
                            </div>
                        </div>

                        <div class="form-grid form-grid--2">
                            <div class="field">
                                <label class="field__label" for="new-type-from">شروع اعتبار (میلادی) <span class="required-mark" aria-hidden="true">*</span></label>
                                <x-date-preview name="effective_from" :value="$isCreate ? old('effective_from') : null">
                                    <input
                                        id="new-type-from"
                                        name="effective_from"
                                        type="date"
                                        class="input ltr @class(['is-invalid' => $isCreate && $errors->has('effective_from')])"
                                        value="{{ $isCreate ? old('effective_from') : '' }}"
                                        required
                                        @input="iso = $event.target.value"
                                    >
                                </x-date-preview>
                                @if ($isCreate && $errors->has('effective_from'))
                                    <p class="field__error"><x-icon name="alert" :size="14" /><span>{{ $errors->first('effective_from') }}</span></p>
                                @endif
                            </div>
                            <div class="field">
                                <label class="field__label" for="new-type-to">پایان اعتبار (میلادی)</label>
                                <x-date-preview name="effective_to" :value="$isCreate ? old('effective_to') : null">
                                    <input
                                        id="new-type-to"
                                        name="effective_to"
                                        type="date"
                                        class="input ltr @class(['is-invalid' => $isCreate && $errors->has('effective_to')])"
                                        value="{{ $isCreate ? old('effective_to') : '' }}"
                                        @input="iso = $event.target.value"
                                    >
                                </x-date-preview>
                                @if ($isCreate && $errors->has('effective_to'))
                                    <p class="field__error"><x-icon name="alert" :size="14" /><span>{{ $errors->first('effective_to') }}</span></p>
                                @endif
                            </div>
                        </div>

                        <div class="form-grid form-grid--2">
                            <div class="form-check">
                                <input type="checkbox" id="new-type-taxable" name="taxable" value="1" @checked($isCreate && old('taxable'))>
                                <label for="new-type-taxable">مشمول مالیات (طبق قواعد تأییدنشده)</label>
                            </div>
                            <div class="form-check">
                                <input type="checkbox" id="new-type-insurable" name="insurable" value="1" @checked($isCreate && old('insurable'))>
                                <label for="new-type-insurable">مشمول بیمه (طبق قواعد تأییدنشده)</label>
                            </div>
                        </div>

                        <div class="form-actions">
                            <button type="submit" class="btn btn--primary btn--sm" data-busy-label="در حال ایجاد…">ایجاد نوع مزایا</button>
                            <button type="button" class="btn btn--ghost btn--sm" @click="closeAdd()">انصراف</button>
                        </div>
                    </form>
                </div>
            </div>
        @endif

        <div class="card__body card__body--flush">
            @if ($allowanceTypes->isEmpty())
                <div class="empty-state empty-state--flush">
                    <span class="empty-state__icon"><x-icon name="file" :size="22" /></span>
                    <h3>هنوز نوع مزایایی تعریف نشده است</h3>
                    <p>برای ثبت مزایای قرارداد، ابتدا نوع مزایا، مبنای محاسبه و تاریخ اعتبار آن را تعریف کنید.</p>
                    @if ($canManage)
                        <div class="empty-state__actions">
                            <button type="button" class="btn btn--secondary" @click="openAdd()">افزودن نوع مزایا</button>
                        </div>
                    @endif
                </div>
            @else
                <div class="table-wrap">
                    <table class="data-table" role="table">
                        <caption class="visually-hidden">انواع مزایای شرکت</caption>
                        <thead>
                            <tr role="row">
                                <th scope="col" role="columnheader">نام</th>
                                <th scope="col" role="columnheader">کد</th>
                                <th scope="col" role="columnheader">مبنا</th>
                                <th scope="col" role="columnheader">مالیات / بیمه</th>
                                <th scope="col" role="columnheader">اعتبار</th>
                                <th scope="col" role="columnheader">منبع</th>
                                @if ($canManage)<th scope="col" role="columnheader">عملیات</th>@endif
                            </tr>
                        </thead>
                        <tbody>
                            @foreach ($allowanceTypes as $type)
                                @php($isUpdate = $activeForm === 'allowance-type.update.'.$type->id)
                                <tr role="row">
                                    <td role="cell"><span class="cell-label">نام</span><span>{{ $type->name }}</span></td>
                                    <td role="cell"><span class="cell-label">کد</span><span class="ltr">{{ $type->code }}</span></td>
                                    <td role="cell"><span class="cell-label">مبنا</span><span>{{ $type->calc_type === 'fixed' ? 'مبلغی' : 'درصدی' }}</span></td>
                                    <td role="cell">
                                        <span class="cell-label">مالیات / بیمه</span>
                                        <span>
                                            {{ $type->taxable ? 'مالیات' : 'بدون مالیات' }}
                                            ·
                                            {{ $type->insurable ? 'بیمه' : 'بدون بیمه' }}
                                        </span>
                                    </td>
                                    <td role="cell">
                                        <span class="cell-label">اعتبار</span>
                                        <span>
                                            از <x-fa-num :value="\App\Support\Jalali::date($type->effective_from) ?? '—'" />
                                            @if ($type->effective_to)
                                                تا <x-fa-num :value="\App\Support\Jalali::date($type->effective_to)" />
                                            @else
                                                (بدون پایان)
                                            @endif
                                        </span>
                                    </td>
                                    <td role="cell"><span class="cell-label">منبع</span><span>{{ $type->source_note ?? '—' }}</span></td>
                                    @if ($canManage)
                                        <td role="cell" class="table-actions-cell">
                                            <span class="cell-label">عملیات</span>
                                            <span class="table-actions">
                                                <button
                                                    type="button"
                                                    class="text-link"
                                                    x-ref="trigger-{{ $type->id }}"
                                                    @click="toggleEdit({{ $type->id }})"
                                                    :aria-expanded="edit === {{ $type->id }} ? 'true' : 'false'"
                                                    aria-controls="allowance-type-editor-{{ $type->id }}"
                                                >ویرایش</button>
                                            </span>
                                        </td>
                                    @endif
                                </tr>
                                @if ($canManage)
                                    <tr
                                        x-show="edit === {{ $type->id }}"
                                        x-cloak
                                        x-transition:enter="motion-fade-enter"
                                        x-transition:enter-start="motion-fade-enter-start"
                                        x-transition:enter-end="motion-fade-enter-end"
                                        x-transition:leave="motion-fade-leave"
                                        x-transition:leave-start="motion-fade-leave-start"
                                        x-transition:leave-end="motion-fade-leave-end"
                                        id="allowance-type-editor-{{ $type->id }}"
                                        role="row"
                                    >
                                        <td colspan="7" role="cell">
                                            <div
                                                class="record-editor"
                                                tabindex="-1"
                                                x-ref="editor-{{ $type->id }}"
                                                @keydown.escape.stop="closeEdit({{ $type->id }})"
                                            >
                                                <div class="record-editor__head">
                                                    <h3 class="record-editor__title">ویرایش «{{ $type->name }}»</h3>
                                                    <button type="button" class="text-link" @click="closeEdit({{ $type->id }})">بستن</button>
                                                </div>
                                                <form method="POST" action="{{ route('settings.allowance-types.update', $type) }}" class="form form--compact">
                                                    @csrf
                                                    @method('PUT')
                                                    <input type="hidden" name="_form" value="allowance-type.update.{{ $type->id }}">
                                                    <p class="field__hint">
                                                        کد <span class="ltr">{{ $type->code }}</span> و مبنای «{{ $type->calc_type === 'fixed' ? 'مبلغی' : 'درصدی' }}» و بازهٔ اعتبار برای حفظ سوابق تغییر نمی‌کنند.
                                                    </p>
                                                    @if ($type->isReferenced())
                                                        <p class="field__hint">این نوع در قراردادها استفاده شده است؛ مشمولیت مالیات و بیمه برای حفظ سابقه قابل تغییر نیست.</p>
                                                    @endif
                                                    <div class="form-grid form-grid--2">
                                                        <div class="field">
                                                            <label class="field__label" for="type-name-{{ $type->id }}">نام</label>
                                                            <input
                                                                id="type-name-{{ $type->id }}"
                                                                name="name"
                                                                class="input @class(['is-invalid' => $isUpdate && $errors->has('name')])"
                                                                value="{{ $isUpdate ? old('name', $type->name) : $type->name }}"
                                                                required
                                                            >
                                                            @if ($isUpdate && $errors->has('name'))
                                                                <p class="field__error"><x-icon name="alert" :size="14" /><span>{{ $errors->first('name') }}</span></p>
                                                            @endif
                                                        </div>
                                                        <div class="field">
                                                            <label class="field__label" for="type-source-{{ $type->id }}">منبع یا یادداشت مستند</label>
                                                            <input
                                                                id="type-source-{{ $type->id }}"
                                                                name="source_note"
                                                                class="input"
                                                                value="{{ $isUpdate ? old('source_note', $type->source_note) : $type->source_note }}"
                                                            >
                                                        </div>
                                                    </div>
                                                    <div class="form-grid form-grid--2">
                                                        <div class="form-check">
                                                            @unless ($type->isReferenced())
                                                                <input type="hidden" name="taxable" value="0">
                                                            @endunless
                                                            <input type="checkbox" id="type-taxable-{{ $type->id }}" name="taxable" value="1" @checked($isUpdate ? old('taxable', $type->taxable) : $type->taxable) @disabled($type->isReferenced())>
                                                            <label for="type-taxable-{{ $type->id }}">مشمول مالیات</label>
                                                        </div>
                                                        <div class="form-check">
                                                            @unless ($type->isReferenced())
                                                                <input type="hidden" name="insurable" value="0">
                                                            @endunless
                                                            <input type="checkbox" id="type-insurable-{{ $type->id }}" name="insurable" value="1" @checked($isUpdate ? old('insurable', $type->insurable) : $type->insurable) @disabled($type->isReferenced())>
                                                            <label for="type-insurable-{{ $type->id }}">مشمول بیمه</label>
                                                        </div>
                                                    </div>
                                                    <div class="form-actions">
                                                        <button type="submit" class="btn btn--primary btn--sm" data-busy-label="در حال ذخیره…">ذخیره</button>
                                                    </div>
                                                </form>
                                            </div>
                                        </td>
                                    </tr>
                                @endif
                            @endforeach
                        </tbody>
                    </table>
                </div>
            @endif
        </div>
    </section>
@endsection
