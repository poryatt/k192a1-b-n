@extends('layouts.app')

@php
    $isEdit = $rulePack->exists;
    $formTitle = $isEdit ? 'ویرایش بستهٔ قواعد — کابین' : 'افزودن بستهٔ قواعد — کابین';
    $heading = $isEdit ? 'ویرایش بستهٔ قواعد' : 'افزودن بستهٔ قواعد';
    $blankRow = [
        'key' => '',
        'value_type' => 'int',
        'unit' => '',
        'source_reference' => '',
        'value_int' => '',
        'value_decimal' => '',
        'value_bool' => '0',
        'value_text' => '',
    ];
    $oldRows = old('values');
    if (is_array($oldRows) && $oldRows !== []) {
        $valueRows = [];
        foreach ($oldRows as $index => $row) {
            $valueRows[$index] = is_array($row) ? array_merge($blankRow, $row) : $blankRow;
        }
    } elseif ($isEdit && $rulePack->values->isNotEmpty()) {
        $valueRows = $rulePack->values
            ->sortBy('key')
            ->values()
            ->map(static fn ($value): array => [
                'key' => $value->key,
                'value_type' => $value->value_type,
                'unit' => $value->unit ?? '',
                'source_reference' => $value->source_reference ?? '',
                'value_int' => $value->value_int ?? '',
                'value_decimal' => $value->value_decimal ?? '',
                'value_bool' => $value->value_bool ? '1' : '0',
                'value_text' => $value->value_text ?? '',
            ])
            ->all();
    } else {
        $valueRows = [$blankRow];
    }
    $nextValueIndex = 0;
    foreach (array_keys($valueRows) as $rowKey) {
        if (is_int($rowKey) || (is_string($rowKey) && ctype_digit($rowKey))) {
            $nextValueIndex = max($nextValueIndex, ((int) $rowKey) + 1);
        }
    }
    $rowValue = static function (array $row, string $key): string {
        $value = $row[$key] ?? '';
        if (is_bool($value)) {
            return $value ? '1' : '0';
        }
        if (! is_scalar($value)) {
            return '';
        }
        return (string) $value;
    };
    $typeOptions = [
        'int' => 'عدد صحیح',
        'decimal' => 'اعشاری',
        'bool' => 'بولی',
        'string' => 'متن',
        'date' => 'تاریخ',
        'json' => 'JSON',
    ];
@endphp

@section('title', $formTitle)

@section('content')
    <nav class="breadcrumb" aria-label="مسیر صفحه">
        <a href="{{ route('settings.rule-packs.index') }}">بسته‌های قواعد</a>
        <x-icon name="chevron-left" :size="14" />
        <span aria-current="page">{{ $isEdit ? 'ویرایش' : 'افزودن' }}</span>
    </nav>

    <div class="page-header">
        <div class="page-header__text">
            <h1>{{ $heading }}</h1>
            <p class="page-header__description">
                فیلدهای ستاره‌دار الزامی‌اند. این فرم فقط پیش‌نویس ثبت می‌کند و هیچ نرخ یا سقف قانونی را پیش‌فرض نمی‌گیرد. بستهٔ تأییدشده قابل ویرایش نیست.
            </p>
        </div>
    </div>

    @include('partials.errors', ['linkFields' => true])

    <form
        method="POST"
        action="{{ $isEdit ? route('settings.rule-packs.update', $rulePack) : route('settings.rule-packs.store') }}"
        class="card"
        novalidate
    >
        @csrf
        @if ($isEdit)
            @method('PUT')
        @endif

        <div class="card__body form">
            <div class="form-grid form-grid--2">
                <div class="field">
                    <label class="field__label" for="title_fa">عنوان بستهٔ قواعد<span class="required-mark" aria-hidden="true">*</span></label>
                    <input
                        id="title_fa"
                        type="text"
                        name="title_fa"
                        @class(['input', 'is-invalid' => $errors->has('title_fa')])
                        value="{{ old('title_fa', $rulePack->title_fa) }}"
                        maxlength="191"
                        required
                        @if ($errors->has('title_fa')) aria-invalid="true" aria-describedby="title_fa-error" @endif
                    >
                    @error('title_fa')
                        <p class="field__error" id="title_fa-error"><x-icon name="alert" :size="14" /><span>{{ $message }}</span></p>
                    @enderror
                </div>

                <div class="field">
                    <label class="field__label" for="code">کد بستهٔ قواعد<span class="required-mark" aria-hidden="true">*</span></label>
                    <input
                        id="code"
                        type="text"
                        name="code"
                        @class(['input', 'ltr', 'is-invalid' => $errors->has('code')])
                        value="{{ old('code', $rulePack->code) }}"
                        maxlength="64"
                        dir="ltr"
                        required
                        @if ($errors->has('code')) aria-invalid="true" aria-describedby="code-error" @endif
                    >
                    <p class="field__hint">کد یکتا در دامنهٔ شرکت و بازهٔ اعتبار است.</p>
                    @error('code')
                        <p class="field__error" id="code-error"><x-icon name="alert" :size="14" /><span>{{ $message }}</span></p>
                    @enderror
                </div>
            </div>

            <div class="form-grid form-grid--2">
                <div class="field">
                    <label class="field__label" for="effective_from">شروع اعتبار (میلادی)<span class="required-mark" aria-hidden="true">*</span></label>
                    <x-date-preview name="effective_from" :value="old('effective_from', $rulePack->effective_from?->format('Y-m-d'))">
                        <input
                            id="effective_from"
                            type="date"
                            name="effective_from"
                            @class(['input', 'ltr', 'is-invalid' => $errors->has('effective_from')])
                            value="{{ old('effective_from', $rulePack->effective_from?->format('Y-m-d')) }}"
                            required
                            @input="iso = $event.target.value"
                            @if ($errors->has('effective_from')) aria-invalid="true" aria-describedby="effective_from-error" @endif
                        >
                    </x-date-preview>
                    @error('effective_from')
                        <p class="field__error" id="effective_from-error"><x-icon name="alert" :size="14" /><span>{{ $message }}</span></p>
                    @enderror
                </div>

                <div class="field">
                    <label class="field__label" for="effective_to">پایان اعتبار (میلادی)</label>
                    <x-date-preview name="effective_to" :value="old('effective_to', $rulePack->effective_to?->format('Y-m-d'))">
                        <input
                            id="effective_to"
                            type="date"
                            name="effective_to"
                            @class(['input', 'ltr', 'is-invalid' => $errors->has('effective_to')])
                            value="{{ old('effective_to', $rulePack->effective_to?->format('Y-m-d')) }}"
                            @input="iso = $event.target.value"
                            @if ($errors->has('effective_to')) aria-invalid="true" aria-describedby="effective_to-error" @endif
                        >
                    </x-date-preview>
                    <p class="field__hint">خالی یعنی بدون پایان.</p>
                    @error('effective_to')
                        <p class="field__error" id="effective_to-error"><x-icon name="alert" :size="14" /><span>{{ $message }}</span></p>
                    @enderror
                </div>
            </div>

            <div class="field">
                <label class="field__label" for="source_note">منبع یا یادداشت مستند</label>
                <input
                    id="source_note"
                    type="text"
                    name="source_note"
                    @class(['input', 'is-invalid' => $errors->has('source_note')])
                    value="{{ old('source_note', $rulePack->source_note) }}"
                    maxlength="2000"
                    @if ($errors->has('source_note')) aria-invalid="true" aria-describedby="source_note-error" @endif
                >
                <p class="field__hint">برای بستهٔ غیرساختگی الزامی است.</p>
                @error('source_note')
                    <p class="field__error" id="source_note-error"><x-icon name="alert" :size="14" /><span>{{ $message }}</span></p>
                @enderror
            </div>

            <div class="form-check">
                <input type="hidden" name="is_synthetic" value="0">
                <input
                    id="is_synthetic"
                    type="checkbox"
                    name="is_synthetic"
                    value="1"
                    @checked((bool) old('is_synthetic', $rulePack->is_synthetic ?? true))
                >
                <label for="is_synthetic">بستهٔ ساختگی (فقط محیط نمونه)</label>
            </div>
            <p class="field__hint">بستهٔ ساختگی در محیط غیرنمونه‌ای قابل تأیید و استفاده نیست.</p>
            @error('is_synthetic')
                <p class="field__error" id="is_synthetic-error"><x-icon name="alert" :size="14" /><span>{{ $message }}</span></p>
            @enderror

            <fieldset
                class="form-section"
                x-data="{
                    nextIndex: {{ $nextValueIndex }},
                    addRow() {
                        const template = this.$refs.rowTemplate;
                        const html = template.innerHTML.split('__INDEX__').join(String(this.nextIndex));
                        const wrapper = document.createElement('div');
                        wrapper.innerHTML = html.trim();
                        this.$refs.valueRows.appendChild(wrapper.firstElementChild);
                        this.nextIndex++;
                    }
                }"
            >
                <legend class="form-section__head">
                    <span class="form-section__icon"><x-icon name="file" :size="18" /></span>
                    <span class="form-section__text">
                        <span class="form-section__title">مقادیر قاعده</span>
                    </span>
                </legend>

                <div class="stack" x-ref="valueRows">
                    @foreach ($valueRows as $index => $row)
                        @php
                            $row = is_array($row) ? array_merge($blankRow, $row) : $blankRow;
                            $rawType = $row['value_type'] ?? 'int';
                            $selectedType = is_string($rawType) && array_key_exists($rawType, $typeOptions) ? $rawType : 'int';
                            $boolValue = $rowValue($row, 'value_bool') === '1' ? '1' : '0';
                            $errorKey = static fn (string $field): string => 'values.'.$index.'.'.$field;
                        @endphp
                        <div class="rule-value-row" data-value-row x-data="{ type: @js($selectedType) }">
                            @if ($errors->has($errorKey('value')))
                                <p class="field__error" id="values-{{ $index }}-value-error"><x-icon name="alert" :size="14" /><span>{{ $errors->first($errorKey('value')) }}</span></p>
                            @endif
                            <div class="form-grid form-grid--2">
                                <div class="field">
                                    <label class="field__label" for="values-{{ $index }}-key">کلید قاعده<span class="required-mark" aria-hidden="true">*</span></label>
                                    <input
                                        id="values-{{ $index }}-key"
                                        type="text"
                                        name="values[{{ $index }}][key]"
                                        @class(['input', 'ltr', 'is-invalid' => $errors->has($errorKey('key'))])
                                        value="{{ $rowValue($row, 'key') }}"
                                        maxlength="96"
                                        dir="ltr"
                                        required
                                    >
                                    @if ($errors->has($errorKey('key')))
                                        <p class="field__error" id="values-{{ $index }}-key-error"><x-icon name="alert" :size="14" /><span>{{ $errors->first($errorKey('key')) }}</span></p>
                                    @endif
                                </div>

                                <div class="field">
                                    <label class="field__label" for="values-{{ $index }}-type">نوع مقدار</label>
                                    <select
                                        id="values-{{ $index }}-type"
                                        name="values[{{ $index }}][value_type]"
                                        @class(['select', 'is-invalid' => $errors->has($errorKey('value_type'))])
                                        x-model="type"
                                    >
                                        @foreach ($typeOptions as $optionValue => $optionLabel)
                                            <option value="{{ $optionValue }}" @selected($selectedType === $optionValue)>{{ $optionLabel }}</option>
                                        @endforeach
                                    </select>
                                    @if ($errors->has($errorKey('value_type')))
                                        <p class="field__error" id="values-{{ $index }}-value_type-error"><x-icon name="alert" :size="14" /><span>{{ $errors->first($errorKey('value_type')) }}</span></p>
                                    @endif
                                </div>

                                <div class="field">
                                    <label class="field__label" for="values-{{ $index }}-unit">واحد</label>
                                    <input
                                        id="values-{{ $index }}-unit"
                                        type="text"
                                        name="values[{{ $index }}][unit]"
                                        @class(['input', 'ltr', 'is-invalid' => $errors->has($errorKey('unit'))])
                                        value="{{ $rowValue($row, 'unit') }}"
                                        maxlength="32"
                                        placeholder="مثال: percent / rial / brackets"
                                    >
                                    @if ($errors->has($errorKey('unit')))
                                        <p class="field__error" id="values-{{ $index }}-unit-error"><x-icon name="alert" :size="14" /><span>{{ $errors->first($errorKey('unit')) }}</span></p>
                                    @endif
                                </div>

                                <div class="field">
                                    <label class="field__label" for="values-{{ $index }}-source-reference">منبع مقدار</label>
                                    <input
                                        id="values-{{ $index }}-source-reference"
                                        type="text"
                                        name="values[{{ $index }}][source_reference]"
                                        @class(['input', 'is-invalid' => $errors->has($errorKey('source_reference'))])
                                        value="{{ $rowValue($row, 'source_reference') }}"
                                        maxlength="191"
                                    >
                                    @if ($errors->has($errorKey('source_reference')))
                                        <p class="field__error" id="values-{{ $index }}-source_reference-error"><x-icon name="alert" :size="14" /><span>{{ $errors->first($errorKey('source_reference')) }}</span></p>
                                    @endif
                                </div>

                                <div class="field form-grid__full" x-show="type === 'int'">
                                    <label class="field__label" for="values-{{ $index }}-value-int">مقدار عدد صحیح</label>
                                    <input
                                        id="values-{{ $index }}-value-int"
                                        type="number"
                                        step="1"
                                        name="values[{{ $index }}][value_int]"
                                        @class(['input', 'ltr', 'is-invalid' => $errors->has($errorKey('value_int'))])
                                        value="{{ $rowValue($row, 'value_int') }}"
                                        :disabled="type !== 'int'"
                                    >
                                    @if ($errors->has($errorKey('value_int')))
                                        <p class="field__error" id="values-{{ $index }}-value_int-error"><x-icon name="alert" :size="14" /><span>{{ $errors->first($errorKey('value_int')) }}</span></p>
                                    @endif
                                </div>

                                <div class="field form-grid__full" x-show="type === 'decimal'">
                                    <label class="field__label" for="values-{{ $index }}-value-decimal">مقدار اعشاری</label>
                                    <input
                                        id="values-{{ $index }}-value-decimal"
                                        type="text"
                                        inputmode="decimal"
                                        name="values[{{ $index }}][value_decimal]"
                                        @class(['input', 'ltr', 'is-invalid' => $errors->has($errorKey('value_decimal'))])
                                        value="{{ $rowValue($row, 'value_decimal') }}"
                                        dir="ltr"
                                        :disabled="type !== 'decimal'"
                                    >
                                    @if ($errors->has($errorKey('value_decimal')))
                                        <p class="field__error" id="values-{{ $index }}-value_decimal-error"><x-icon name="alert" :size="14" /><span>{{ $errors->first($errorKey('value_decimal')) }}</span></p>
                                    @endif
                                </div>

                                <div class="field form-grid__full" x-show="type === 'bool'">
                                    <label class="field__label" for="values-{{ $index }}-value-bool">بولی (بله)</label>
                                    <select
                                        id="values-{{ $index }}-value-bool"
                                        name="values[{{ $index }}][value_bool]"
                                        class="select"
                                        :disabled="type !== 'bool'"
                                    >
                                        <option value="1" @selected($boolValue === '1')>بله</option>
                                        <option value="0" @selected($boolValue !== '1')>خیر</option>
                                    </select>
                                    @if ($errors->has($errorKey('value_bool')))
                                        <p class="field__error" id="values-{{ $index }}-value_bool-error"><x-icon name="alert" :size="14" /><span>{{ $errors->first($errorKey('value_bool')) }}</span></p>
                                    @endif
                                </div>

                                <div class="field form-grid__full" x-show="type === 'string' || type === 'date' || type === 'json'">
                                    <label class="field__label" for="values-{{ $index }}-value-text">مقدار متنی / تاریخ / JSON</label>
                                    <textarea
                                        id="values-{{ $index }}-value-text"
                                        name="values[{{ $index }}][value_text]"
                                        @class(['input', 'is-invalid' => $errors->has($errorKey('value_text'))])
                                        rows="2"
                                        :disabled="type !== 'string' && type !== 'date' && type !== 'json'"
                                    >{{ $rowValue($row, 'value_text') }}</textarea>
                                    @if ($errors->has($errorKey('value_text')))
                                        <p class="field__error" id="values-{{ $index }}-value_text-error"><x-icon name="alert" :size="14" /><span>{{ $errors->first($errorKey('value_text')) }}</span></p>
                                    @endif
                                </div>
                            </div>

                            <div class="form-actions">
                                <button type="button" class="btn btn--ghost btn--sm" @click="$el.closest('[data-value-row]').remove()">حذف ردیف</button>
                            </div>
                        </div>
                    @endforeach
                </div>

                <template x-ref="rowTemplate">
                    <div class="rule-value-row" data-value-row x-data="{ type: 'int' }">
                        <div class="form-grid form-grid--2">
                            <div class="field">
                                <label class="field__label" for="values-__INDEX__-key">کلید قاعده<span class="required-mark" aria-hidden="true">*</span></label>
                                <input
                                    id="values-__INDEX__-key"
                                    type="text"
                                    name="values[__INDEX__][key]"
                                    class="input ltr"
                                    maxlength="96"
                                    dir="ltr"
                                    required
                                >
                            </div>

                            <div class="field">
                                <label class="field__label" for="values-__INDEX__-type">نوع مقدار</label>
                                <select id="values-__INDEX__-type" name="values[__INDEX__][value_type]" class="select" x-model="type">
                                    @foreach ($typeOptions as $optionValue => $optionLabel)
                                        <option value="{{ $optionValue }}" @selected($optionValue === 'int')>{{ $optionLabel }}</option>
                                    @endforeach
                                </select>
                            </div>

                            <div class="field">
                                <label class="field__label" for="values-__INDEX__-unit">واحد</label>
                                <input
                                    id="values-__INDEX__-unit"
                                    type="text"
                                    name="values[__INDEX__][unit]"
                                    class="input ltr"
                                    maxlength="32"
                                    placeholder="مثال: percent / rial / brackets"
                                >
                            </div>

                            <div class="field">
                                <label class="field__label" for="values-__INDEX__-source-reference">منبع مقدار</label>
                                <input
                                    id="values-__INDEX__-source-reference"
                                    type="text"
                                    name="values[__INDEX__][source_reference]"
                                    class="input"
                                    maxlength="191"
                                >
                            </div>

                            <div class="field form-grid__full" x-show="type === 'int'">
                                <label class="field__label" for="values-__INDEX__-value-int">مقدار عدد صحیح</label>
                                <input
                                    id="values-__INDEX__-value-int"
                                    type="number"
                                    step="1"
                                    name="values[__INDEX__][value_int]"
                                    class="input ltr"
                                    :disabled="type !== 'int'"
                                >
                            </div>

                            <div class="field form-grid__full" x-show="type === 'decimal'">
                                <label class="field__label" for="values-__INDEX__-value-decimal">مقدار اعشاری</label>
                                <input
                                    id="values-__INDEX__-value-decimal"
                                    type="text"
                                    inputmode="decimal"
                                    name="values[__INDEX__][value_decimal]"
                                    class="input ltr"
                                    dir="ltr"
                                    :disabled="type !== 'decimal'"
                                >
                            </div>

                            <div class="field form-grid__full" x-show="type === 'bool'">
                                <label class="field__label" for="values-__INDEX__-value-bool">بولی (بله)</label>
                                <select
                                    id="values-__INDEX__-value-bool"
                                    name="values[__INDEX__][value_bool]"
                                    class="select"
                                    :disabled="type !== 'bool'"
                                >
                                    <option value="1">بله</option>
                                    <option value="0" selected>خیر</option>
                                </select>
                            </div>

                            <div class="field form-grid__full" x-show="type === 'string' || type === 'date' || type === 'json'">
                                <label class="field__label" for="values-__INDEX__-value-text">مقدار متنی / تاریخ / JSON</label>
                                <textarea
                                    id="values-__INDEX__-value-text"
                                    name="values[__INDEX__][value_text]"
                                    class="input"
                                    rows="2"
                                    :disabled="type !== 'string' && type !== 'date' && type !== 'json'"
                                ></textarea>
                            </div>
                        </div>

                        <div class="form-actions">
                            <button type="button" class="btn btn--ghost btn--sm" @click="$el.closest('[data-value-row]').remove()">حذف ردیف</button>
                        </div>
                    </div>
                </template>

                <div class="form-actions">
                    <button type="button" class="btn btn--secondary btn--sm" @click="addRow()">
                        <x-icon name="plus" :size="16" />
                        افزودن ردیف مقدار
                    </button>
                </div>
            </fieldset>

            <div class="form-actions">
                <button type="submit" class="btn btn--primary" data-busy-label="در حال ذخیره…">
                    {{ $isEdit ? 'ذخیرهٔ تغییرات پیش‌نویس' : 'ثبت پیش‌نویس بستهٔ قواعد' }}
                </button>
                <a class="btn btn--ghost" href="{{ route('settings.rule-packs.index') }}">بازگشت به فهرست</a>
            </div>
        </div>
    </form>
@endsection
