@extends('layouts.app')

@section('title', 'قرارداد '.$contract->contract_no.' — کابین')

@section('content')
    @php
        $canManage = auth()->user()->can('update', $contract);
        $isCancelled = $contract->status === 'cancelled';
        $activeForm = old('_form');
        $openAllowanceAdd = $activeForm === 'allowance.create';
        $openAllowanceEdit = null;
        foreach ($contract->allowances as $item) {
            if ($activeForm === 'allowance.update.'.$item->id) {
                $openAllowanceEdit = $item->id;
            }
        }
        $statusCode = $contract->displayStatus();
        $statusTone = match ($statusCode) {
            'current' => 'success',
            'upcoming', 'draft' => 'info',
            'cancelled', 'expired', 'ended' => 'neutral',
            default => 'neutral',
        };
    @endphp

    <nav class="breadcrumb" aria-label="مسیر صفحه">
        <a href="{{ route('employees.index') }}">کارمندان</a>
        <x-icon name="chevron-left" :size="14" />
        <a href="{{ route('employees.show', $contract->employee) }}">{{ $contract->employee->full_name }}</a>
        <x-icon name="chevron-left" :size="14" />
        <span aria-current="page">قرارداد {{ $contract->contract_no }}</span>
    </nav>

    <div class="stack">
        <section class="card" aria-labelledby="contract-heading">
            <div class="profile-head">
                <div class="profile-head__text">
                    <h1 class="profile-head__name" id="contract-heading">قرارداد {{ $contract->contract_no }}</h1>
                    <div class="profile-head__meta">
                        <span class="status status--{{ $statusTone }}">
                            <span class="status__dot" aria-hidden="true"></span>
                            {{ \App\Models\Contract::STATUS_LABELS[$statusCode] ?? $statusCode }}
                        </span>
                        <span>{{ \App\Models\Contract::TYPE_LABELS[$contract->type] ?? $contract->type }}</span>
                        <span>{{ $contract->employee->full_name }}</span>
                    </div>
                </div>
                <div class="profile-head__actions">
                    <a class="text-link" href="{{ route('employees.show', $contract->employee) }}">بازگشت به پروندهٔ کارمند</a>
                    @if ($canManage)
                        <a class="btn btn--secondary" href="{{ route('contracts.edit', $contract) }}">
                            <x-icon name="settings" :size="16" />
                            ویرایش قرارداد
                        </a>
                    @endif
                </div>
            </div>
        </section>

        @if ($isCancelled)
            <div class="alert alert--warning" role="note">
                <span class="alert__icon"><x-icon name="info" :size="18" /></span>
                <span class="alert__content">
                    <span class="alert__body">این قرارداد لغوشده است؛ امکان افزودن یا ویرایش مزایا و ثبت تغییر مزد وجود ندارد.</span>
                </span>
            </div>
        @endif

        <section class="facts-surface" aria-label="اطلاعات قرارداد">
            <div class="facts-group">
                <h2>بازهٔ قرارداد</h2>
                <dl class="fact-grid">
                    <div class="fact">
                        <dt class="fact__label">تاریخ شروع</dt>
                        <dd class="fact__value"><x-fa-num :value="$startDateJalali ?? '—'" /></dd>
                    </div>
                    <div class="fact">
                        <dt class="fact__label">تاریخ پایان</dt>
                        <dd class="fact__value"><x-fa-num :value="$endDateJalali ?: '—'" /></dd>
                    </div>
                    <div class="fact">
                        <dt class="fact__label">تاریخ امضا</dt>
                        <dd class="fact__value"><x-fa-num :value="$signedAtJalali ?: '—'" /></dd>
                    </div>
                </dl>
            </div>

            <div class="facts-group">
                <h2>مزد پایه</h2>
                <dl class="fact-grid">
                    <div class="fact">
                        <dt class="fact__label">مزد ثبت‌شده در قرارداد</dt>
                        <dd class="fact__value"><x-fa-num :value="number_format($contract->base_salary_rial)" /> ریال</dd>
                    </div>
                    <div class="fact">
                        <dt class="fact__label">مزد جاری (با اعمال تغییرات مؤثر)</dt>
                        <dd class="fact__value"><x-fa-num :value="number_format($currentBase)" /> ریال</dd>
                    </div>
                </dl>
            </div>
        </section>

        {{-- Allowances --}}
        <section class="card" id="allowances" aria-labelledby="allowances-title" x-data="inlineEditor(@js($openAllowanceAdd), @js($openAllowanceEdit))">
            <div class="card__header">
                <h2 class="card__title" id="allowances-title">
                    <x-icon name="file" :size="18" />
                    مزایای قرارداد
                    <span class="count-pill"><x-fa-num :value="$contract->allowances->count()" /></span>
                </h2>
                @if ($canManageAllowances && ! $isCancelled && $allowanceTypes->isNotEmpty())
                    <button
                        type="button"
                        class="btn btn--secondary btn--sm"
                        x-ref="addTrigger"
                        @click="openAdd()"
                        :aria-expanded="add ? 'true' : 'false'"
                        aria-controls="allowance-add-panel"
                    >
                        <x-icon name="plus" :size="16" />
                        افزودن مقدار مزایا
                    </button>
                @endif
            </div>

            @if ($canManageAllowances && ! $isCancelled && $allowanceTypes->isEmpty())
                <div class="card__body">
                    <div class="alert alert--info" role="note">
                        <span class="alert__icon"><x-icon name="info" :size="18" /></span>
                        <span class="alert__content">
                            <span class="alert__title">هنوز نوع مزایایی تعریف نشده است.</span>
                            <span class="alert__body">
                                پیش از ثبت مقدار مزایا، در صفحهٔ
                                <a href="{{ route('settings.allowance-types.index') }}">انواع مزایا</a>
                                نوع مزایا را با مبنای محاسبه و تاریخ اعتبار تعریف کنید.
                            </span>
                        </span>
                    </div>
                </div>
            @endif

            @if ($canManageAllowances && ! $isCancelled && $allowanceTypes->isNotEmpty())
                <div
                    class="inline-add"
                    id="allowance-add-panel"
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
                        <form method="POST" action="{{ route('contracts.allowances.store', $contract) }}" class="form form--compact">
                            @csrf
                            <input type="hidden" name="_form" value="allowance.create">
                            <div class="form-grid form-grid--2">
                                <div class="field">
                                    <label class="field__label" for="new-allowance-type">نوع مزایا <span class="required-mark" aria-hidden="true">*</span></label>
                                    <select id="new-allowance-type" name="allowance_type_id" class="select @class(['is-invalid' => $openAllowanceAdd && $errors->has('allowance_type_id')])" required>
                                        <option value="">انتخاب کنید</option>
                                        @foreach ($allowanceTypes as $type)
                                            <option value="{{ $type->id }}" @selected($openAllowanceAdd && (string) old('allowance_type_id') === (string) $type->id)>
                                                {{ $type->name }} ({{ $type->calc_type === 'fixed' ? 'مبلغی' : 'درصدی' }})
                                            </option>
                                        @endforeach
                                    </select>
                                    @if ($openAllowanceAdd && $errors->has('allowance_type_id'))
                                        <p class="field__error"><x-icon name="alert" :size="14" /><span>{{ $errors->first('allowance_type_id') }}</span></p>
                                    @endif
                                </div>
                                <div class="field">
                                    <label class="field__label" for="new-allowance-amount">مبلغ (ریال)</label>
                                    <input
                                        id="new-allowance-amount"
                                        name="amount_rial"
                                        type="number"
                                        inputmode="numeric"
                                        min="0"
                                        step="1"
                                        class="input ltr @class(['is-invalid' => $openAllowanceAdd && $errors->has('amount_rial')])"
                                        value="{{ $openAllowanceAdd ? old('amount_rial') : '' }}"
                                    >
                                    <p class="field__hint">برای نوع مبلغی الزامی است؛ فقط عدد صحیح به ریال.</p>
                                    @if ($openAllowanceAdd && $errors->has('amount_rial'))
                                        <p class="field__error"><x-icon name="alert" :size="14" /><span>{{ $errors->first('amount_rial') }}</span></p>
                                    @endif
                                </div>
                                <div class="field">
                                    <label class="field__label" for="new-allowance-percent">درصد</label>
                                    <input
                                        id="new-allowance-percent"
                                        name="percent"
                                        type="number"
                                        inputmode="decimal"
                                        min="0"
                                        max="100"
                                        step="0.01"
                                        class="input ltr @class(['is-invalid' => $openAllowanceAdd && $errors->has('percent')])"
                                        value="{{ $openAllowanceAdd ? old('percent') : '' }}"
                                    >
                                    <p class="field__hint">برای نوع درصدی الزامی است؛ بین ۰ تا ۱۰۰.</p>
                                    @if ($openAllowanceAdd && $errors->has('percent'))
                                        <p class="field__error"><x-icon name="alert" :size="14" /><span>{{ $errors->first('percent') }}</span></p>
                                    @endif
                                </div>
                                <div class="field">
                                    <label class="field__label" for="new-allowance-source">منبع یا مستند <span class="required-mark" aria-hidden="true">*</span></label>
                                    <input
                                        id="new-allowance-source"
                                        name="source"
                                        class="input @class(['is-invalid' => $openAllowanceAdd && $errors->has('source')])"
                                        value="{{ $openAllowanceAdd ? old('source') : '' }}"
                                        placeholder="مثال: قرارداد شمارهٔ ...، بند ..."
                                        required
                                    >
                                    @if ($openAllowanceAdd && $errors->has('source'))
                                        <p class="field__error"><x-icon name="alert" :size="14" /><span>{{ $errors->first('source') }}</span></p>
                                    @endif
                                </div>
                            </div>
                            <div class="form-grid form-grid--2">
                                <div class="field">
                                    <label class="field__label" for="new-allowance-from">تاریخ اثر (میلادی) <span class="required-mark" aria-hidden="true">*</span></label>
                                    <x-date-preview name="effective_from" :value="$openAllowanceAdd ? old('effective_from') : null">
                                        <input
                                            id="new-allowance-from"
                                            name="effective_from"
                                            type="date"
                                            class="input ltr @class(['is-invalid' => $openAllowanceAdd && $errors->has('effective_from')])"
                                            value="{{ $openAllowanceAdd ? old('effective_from') : '' }}"
                                            required
                                            @input="iso = $event.target.value"
                                        >
                                    </x-date-preview>
                                    @if ($openAllowanceAdd && $errors->has('effective_from'))
                                        <p class="field__error"><x-icon name="alert" :size="14" /><span>{{ $errors->first('effective_from') }}</span></p>
                                    @endif
                                </div>
                                <div class="field">
                                    <label class="field__label" for="new-allowance-to">تاریخ پایان اثر (میلادی)</label>
                                    <x-date-preview name="effective_to" :value="$openAllowanceAdd ? old('effective_to') : null">
                                        <input
                                            id="new-allowance-to"
                                            name="effective_to"
                                            type="date"
                                            class="input ltr @class(['is-invalid' => $openAllowanceAdd && $errors->has('effective_to')])"
                                            value="{{ $openAllowanceAdd ? old('effective_to') : '' }}"
                                            @input="iso = $event.target.value"
                                        >
                                    </x-date-preview>
                                    @if ($openAllowanceAdd && $errors->has('effective_to'))
                                        <p class="field__error"><x-icon name="alert" :size="14" /><span>{{ $errors->first('effective_to') }}</span></p>
                                    @endif
                                </div>
                            </div>
                            <div class="form-actions">
                                <button type="submit" class="btn btn--primary btn--sm" data-busy-label="در حال ثبت…">ثبت مقدار مزایا</button>
                                <button type="button" class="btn btn--ghost btn--sm" @click="closeAdd()">انصراف</button>
                            </div>
                        </form>
                    </div>
                </div>
            @endif

            <div class="card__body card__body--flush">
                @if ($contract->allowances->isEmpty())
                    <div class="empty-state empty-state--flush">
                        <span class="empty-state__icon"><x-icon name="file" :size="22" /></span>
                        <h3>مقدار مزایایی برای این قرارداد ثبت نشده است</h3>
                        <p>هر مقدار مزایا باید نوع، مبلغ یا درصد، تاریخ اثر و منبع مشخص داشته باشد.</p>
                    </div>
                @else
                    <div class="table-wrap">
                        <table class="data-table" role="table">
                            <caption class="visually-hidden">مزایای قرارداد</caption>
                            <thead>
                                <tr role="row">
                                    <th scope="col" role="columnheader">نوع مزایا</th>
                                    <th scope="col" role="columnheader">مقدار</th>
                                    <th scope="col" role="columnheader">بازهٔ اثر</th>
                                    <th scope="col" role="columnheader">منبع</th>
                                    @if ($canManageAllowances && ! $isCancelled)<th scope="col" role="columnheader">عملیات</th>@endif
                                </tr>
                            </thead>
                            <tbody>
                                @foreach ($contract->allowances as $allowance)
                                    @php($isUpdate = $activeForm === 'allowance.update.'.$allowance->id)
                                    <tr role="row">
                                        <td role="cell">
                                            <span class="cell-label">نوع مزایا</span>
                                            <span>{{ $allowance->allowanceType->name }}</span>
                                            <span class="field__hint">{{ $allowance->allowanceType->calc_type === 'fixed' ? 'مبلغی' : 'درصدی' }}</span>
                                        </td>
                                        <td role="cell">
                                            <span class="cell-label">مقدار</span>
                                            <span>
                                                <x-fa-num :value="$allowance->valueLabel()" />
                                            </span>
                                        </td>
                                        <td role="cell">
                                            <span class="cell-label">بازهٔ اثر</span>
                                            <span>
                                                <x-fa-num :value="\App\Support\Jalali::date($allowance->effective_from) ?? '—'" />
                                                @if ($allowance->effective_to)
                                                    تا <x-fa-num :value="\App\Support\Jalali::date($allowance->effective_to)" />
                                                @else
                                                    (بدون پایان)
                                                @endif
                                            </span>
                                        </td>
                                        <td role="cell"><span class="cell-label">منبع</span><span>{{ $allowance->source }}</span></td>
                                        @if ($canManageAllowances && ! $isCancelled)
                                            <td role="cell" class="table-actions-cell">
                                                <span class="cell-label">عملیات</span>
                                                <span class="table-actions">
                                                    <button
                                                        type="button"
                                                        class="text-link"
                                                        x-ref="trigger-{{ $allowance->id }}"
                                                        @click="toggleEdit({{ $allowance->id }})"
                                                        :aria-expanded="edit === {{ $allowance->id }} ? 'true' : 'false'"
                                                        aria-controls="allowance-editor-{{ $allowance->id }}"
                                                    >ویرایش</button>
                                                </span>
                                            </td>
                                        @endif
                                    </tr>
                                    @if ($canManageAllowances && ! $isCancelled)
                                        <tr
                                            x-show="edit === {{ $allowance->id }}"
                                            x-cloak
                                            x-transition:enter="motion-fade-enter"
                                            x-transition:enter-start="motion-fade-enter-start"
                                            x-transition:enter-end="motion-fade-enter-end"
                                            x-transition:leave="motion-fade-leave"
                                            x-transition:leave-start="motion-fade-leave-start"
                                            x-transition:leave-end="motion-fade-leave-end"
                                            id="allowance-editor-{{ $allowance->id }}"
                                            role="row"
                                        >
                                            <td colspan="5" role="cell">
                                                <div
                                                    class="record-editor"
                                                    tabindex="-1"
                                                    x-ref="editor-{{ $allowance->id }}"
                                                    @keydown.escape.stop="closeEdit({{ $allowance->id }})"
                                                >
                                                    <div class="record-editor__head">
                                                        <h3 class="record-editor__title">ویرایش مقدار «{{ $allowance->allowanceType->name }}»</h3>
                                                        <button type="button" class="text-link" @click="closeEdit({{ $allowance->id }})">بستن</button>
                                                    </div>
                                                    <form method="POST" action="{{ route('contracts.allowances.update', [$contract, $allowance]) }}" class="form form--compact">
                                                        @csrf
                                                        @method('PUT')
                                                        <input type="hidden" name="_form" value="allowance.update.{{ $allowance->id }}">
                                                        <input type="hidden" name="allowance_type_id" value="{{ $allowance->allowance_type_id }}">
                                                        <div class="form-grid form-grid--2">
                                                            @if ($allowance->allowanceType->calc_type === 'fixed')
                                                                <div class="field">
                                                                    <label class="field__label" for="allowance-amount-{{ $allowance->id }}">مبلغ (ریال)</label>
                                                                    <input
                                                                        id="allowance-amount-{{ $allowance->id }}"
                                                                        name="amount_rial"
                                                                        type="number"
                                                                        inputmode="numeric"
                                                                        min="0"
                                                                        step="1"
                                                                        class="input ltr"
                                                                        value="{{ $isUpdate ? old('amount_rial', $allowance->amount_rial) : $allowance->amount_rial }}"
                                                                        required
                                                                    >
                                                                </div>
                                                            @else
                                                                <div class="field">
                                                                    <label class="field__label" for="allowance-percent-{{ $allowance->id }}">درصد</label>
                                                                    <input
                                                                        id="allowance-percent-{{ $allowance->id }}"
                                                                        name="percent"
                                                                        type="number"
                                                                        inputmode="decimal"
                                                                        min="0"
                                                                        max="100"
                                                                        step="0.01"
                                                                        class="input ltr"
                                                                        value="{{ $isUpdate ? old('percent', $allowance->percent) : $allowance->percent }}"
                                                                        required
                                                                    >
                                                                </div>
                                                            @endif
                                                            <div class="field">
                                                                <label class="field__label" for="allowance-source-{{ $allowance->id }}">منبع یا مستند</label>
                                                                <input
                                                                    id="allowance-source-{{ $allowance->id }}"
                                                                    name="source"
                                                                    class="input"
                                                                    value="{{ $isUpdate ? old('source', $allowance->source) : $allowance->source }}"
                                                                    required
                                                                >
                                                            </div>
                                                        </div>
                                                        <div class="form-grid form-grid--2">
                                                            <div class="field">
                                                                <label class="field__label" for="allowance-from-{{ $allowance->id }}">تاریخ اثر (میلادی)</label>
                                                                <x-date-preview name="effective_from_{{ $allowance->id }}" :value="$isUpdate ? old('effective_from', $allowance->effective_from?->format('Y-m-d')) : $allowance->effective_from?->format('Y-m-d')">
                                                                    <input
                                                                        id="allowance-from-{{ $allowance->id }}"
                                                                        name="effective_from"
                                                                        type="date"
                                                                        class="input ltr"
                                                                        value="{{ $isUpdate ? old('effective_from', $allowance->effective_from?->format('Y-m-d')) : $allowance->effective_from?->format('Y-m-d') }}"
                                                                        required
                                                                        @input="iso = $event.target.value"
                                                                    >
                                                                </x-date-preview>
                                                            </div>
                                                            <div class="field">
                                                                <label class="field__label" for="allowance-to-{{ $allowance->id }}">تاریخ پایان اثر (میلادی)</label>
                                                                <x-date-preview name="effective_to_{{ $allowance->id }}" :value="$isUpdate ? old('effective_to', $allowance->effective_to?->format('Y-m-d')) : $allowance->effective_to?->format('Y-m-d')">
                                                                    <input
                                                                        id="allowance-to-{{ $allowance->id }}"
                                                                        name="effective_to"
                                                                        type="date"
                                                                        class="input ltr"
                                                                        value="{{ $isUpdate ? old('effective_to', $allowance->effective_to?->format('Y-m-d')) : $allowance->effective_to?->format('Y-m-d') }}"
                                                                        @input="iso = $event.target.value"
                                                                    >
                                                                </x-date-preview>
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

        {{-- Salary changes --}}
        <section class="card" id="salary-changes" aria-labelledby="salary-changes-title">
            <div class="card__header">
                <h2 class="card__title" id="salary-changes-title">
                    <x-icon name="activity" :size="18" />
                    تاریخچهٔ تغییر مزد
                    <span class="count-pill"><x-fa-num :value="$contract->salaryChanges->count()" /></span>
                </h2>
            </div>

            @if ($canApprove && ! $isCancelled)
                <div class="card__body">
                    <form
                        method="POST"
                        action="{{ route('contracts.salary-changes.store', $contract) }}"
                        class="form form--compact"
                        @submit="if (!window.confirm('ثبت تغییر مزد قطعی است و سابقهٔ قبلی حفظ می‌شود. ادامه می‌دهید؟')) $event.preventDefault()"
                    >
                        @csrf
                        <input type="hidden" name="_form" value="salary.change">
                        <h3 class="form-section__title">ثبت تغییر مزد</h3>
                        <div class="form-grid form-grid--2">
                            <div class="field">
                                <label class="field__label" for="new_base_rial">مزد پایهٔ جدید (ریال) <span class="required-mark" aria-hidden="true">*</span></label>
                                <input
                                    id="new_base_rial"
                                    name="new_base_rial"
                                    type="number"
                                    inputmode="numeric"
                                    min="0"
                                    step="1"
                                    class="input ltr @error('new_base_rial') is-invalid @enderror"
                                    value="{{ old('new_base_rial') }}"
                                    required
                                    @error('new_base_rial') aria-invalid="true" aria-describedby="new_base_rial-error" @enderror
                                >
                                @error('new_base_rial')
                                    <p class="field__error" id="new_base_rial-error"><x-icon name="alert" :size="14" /><span>{{ $message }}</span></p>
                                @enderror
                            </div>
                            <div class="field">
                                <label class="field__label" for="effective_date">تاریخ اثر (میلادی) <span class="required-mark" aria-hidden="true">*</span></label>
                                <x-date-preview name="effective_date" :value="old('effective_date')">
                                    <input
                                        id="effective_date"
                                        name="effective_date"
                                        type="date"
                                        class="input ltr @error('effective_date') is-invalid @enderror"
                                        value="{{ old('effective_date') }}"
                                        required
                                        @input="iso = $event.target.value"
                                        @error('effective_date') aria-invalid="true" aria-describedby="effective_date-error" @enderror
                                    >
                                </x-date-preview>
                                @error('effective_date')
                                    <p class="field__error" id="effective_date-error"><x-icon name="alert" :size="14" /><span>{{ $message }}</span></p>
                                @enderror
                            </div>
                        </div>
                        <div class="field">
                            <label class="field__label" for="reason">دلیل تغییر مزد <span class="required-mark" aria-hidden="true">*</span></label>
                            <textarea
                                id="reason"
                                name="reason"
                                rows="3"
                                class="input @error('reason') is-invalid @enderror"
                                required
                                @error('reason') aria-invalid="true" aria-describedby="reason-error" @enderror
                            >{{ old('reason') }}</textarea>
                            @error('reason')
                                <p class="field__error" id="reason-error"><x-icon name="alert" :size="14" /><span>{{ $message }}</span></p>
                            @enderror
                        </div>
                        <div class="form-actions">
                            <button type="submit" class="btn btn--primary btn--sm" data-busy-label="در حال ثبت…">ثبت با تأیید من</button>
                            <span class="field__hint">تأییدکننده: {{ auth()->user()->name }} — مزد فعلی در این تاریخ: <x-fa-num :value="number_format($currentBase)" /> ریال</span>
                        </div>
                    </form>
                </div>
            @elseif (! $isCancelled)
                <div class="card__body">
                    <p class="field__hint">
                        ثبت تغییر مزد فقط توسط تأییدکنندهٔ مجاز انجام می‌شود. شما می‌توانید تاریخچه را ببینید اما نمی‌توانید تغییر مزد ثبت یا تأیید کنید.
                    </p>
                </div>
            @endif

            <div class="card__body card__body--flush">
                @if ($contract->salaryChanges->isEmpty())
                    <div class="empty-state empty-state--flush">
                        <span class="empty-state__icon"><x-icon name="activity" :size="22" /></span>
                        <h3>هنوز تغییر مزدی ثبت نشده است</h3>
                        <p>مزد پایهٔ قرارداد مبنای فعلی است. هر تغییر بعدی با تاریخ اثر و دلیل ثبت می‌شود.</p>
                    </div>
                @else
                    @php($salaryChanges = $contract->salaryChanges->sortByDesc('effective_date'))
                    <div class="table-wrap">
                        <table class="data-table" role="table">
                            <caption class="visually-hidden">تاریخچهٔ تغییر مزد قرارداد</caption>
                            <thead>
                                <tr role="row">
                                    <th scope="col" role="columnheader">تاریخ اثر</th>
                                    <th scope="col" role="columnheader">مزد قبلی</th>
                                    <th scope="col" role="columnheader">مزد جدید</th>
                                    <th scope="col" role="columnheader">دلیل</th>
                                    <th scope="col" role="columnheader">تأییدکننده</th>
                                </tr>
                            </thead>
                            <tbody>
                                @foreach ($salaryChanges as $change)
                                    <tr role="row">
                                        <td role="cell"><span class="cell-label">تاریخ اثر</span><span><x-fa-num :value="\App\Support\Jalali::date($change->effective_date)" /></span></td>
                                        <td role="cell"><span class="cell-label">مزد قبلی</span><span><x-fa-num :value="number_format($change->old_base_rial)" /> ریال</span></td>
                                        <td role="cell"><span class="cell-label">مزد جدید</span><span><x-fa-num :value="number_format($change->new_base_rial)" /> ریال</span></td>
                                        <td role="cell"><span class="cell-label">دلیل</span><span>{{ $change->reason }}</span></td>
                                        <td role="cell">
                                            <span class="cell-label">تأییدکننده</span>
                                            <span>{{ $change->approver?->name ?? '—' }}</span>
                                            @if ($change->approved_at)
                                                <span class="field__hint"><x-fa-num :value="\App\Support\Jalali::dateTime($change->approved_at)" /></span>
                                            @endif
                                        </td>
                                    </tr>
                                @endforeach
                            </tbody>
                        </table>
                    </div>
                @endif
            </div>
        </section>
    </div>
@endsection
