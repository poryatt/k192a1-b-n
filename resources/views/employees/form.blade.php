@extends('layouts.app')

@section('title', $employee->exists ? 'ویرایش کارمند — کابین' : 'افزودن کارمند — کابین')

@section('content')
    @php
        $isEdit = $employee->exists;
        $action = $isEdit ? route('employees.update', $employee) : route('employees.store');
    @endphp

    <nav class="breadcrumb" aria-label="مسیر صفحه">
        <a href="{{ route('employees.index') }}">کارمندان</a>
        <x-icon name="chevron-left" :size="14" />
        <span aria-current="page">{{ $isEdit ? 'ویرایش' : 'افزودن' }}</span>
    </nav>

    <div class="page-header">
        <div class="page-header__text">
            <h1>{{ $isEdit ? 'ویرایش پروندهٔ '.$employee->full_name : 'افزودن کارمند' }}</h1>
            <p class="page-header__description">
                فیلدهای ستاره‌دار الزامی‌اند. تاریخ‌ها را میلادی وارد کنید؛ معادل شمسی زیر هر فیلد نمایش داده می‌شود.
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
                    <legend class="form-section__title">هویت فردی</legend>

                    <div class="form-grid form-grid--2">
                        <div class="field">
                            <label class="field__label" for="first_name">نام <span class="required-mark" aria-hidden="true">*</span></label>
                            <input
                                id="first_name"
                                name="first_name"
                                class="input @error('first_name') is-invalid @enderror"
                                value="{{ old('first_name', $employee->first_name) }}"
                                required
                                autocomplete="given-name"
                                @error('first_name') aria-invalid="true" aria-describedby="first_name-error" @enderror
                            >
                            @error('first_name')
                                <p class="field__error" id="first_name-error">
                                    <x-icon name="alert" :size="14" />
                                    <span>{{ $message }}</span>
                                </p>
                            @enderror
                        </div>

                        <div class="field">
                            <label class="field__label" for="last_name">نام خانوادگی <span class="required-mark" aria-hidden="true">*</span></label>
                            <input
                                id="last_name"
                                name="last_name"
                                class="input @error('last_name') is-invalid @enderror"
                                value="{{ old('last_name', $employee->last_name) }}"
                                required
                                autocomplete="family-name"
                                @error('last_name') aria-invalid="true" aria-describedby="last_name-error" @enderror
                            >
                            @error('last_name')
                                <p class="field__error" id="last_name-error">
                                    <x-icon name="alert" :size="14" />
                                    <span>{{ $message }}</span>
                                </p>
                            @enderror
                        </div>
                    </div>

                    <div class="form-grid form-grid--2">
                        <div class="field">
                            <label class="field__label" for="national_id">
                                کد ملی
                                @unless ($isEdit)
                                    <span class="required-mark" aria-hidden="true">*</span>
                                @endunless
                            </label>
                            <input
                                id="national_id"
                                name="national_id"
                                inputmode="numeric"
                                maxlength="10"
                                class="input ltr @error('national_id') is-invalid @enderror"
                                placeholder="{{ $isEdit ? 'برای تغییر، کد ملی جدید را وارد کنید' : '۱۰ رقم' }}"
                                aria-describedby="national_id-hint @error('national_id') national_id-error @enderror"
                                @error('national_id') aria-invalid="true" @enderror
                            >
                            @if ($isEdit)
                                <p class="field__hint" id="national_id-hint">
                                    کد ملی فعلی: <span class="ltr">{{ $employee->masked_national_id }}</span> — خالی بگذارید تا تغییر نکند.
                                </p>
                            @else
                                <p class="field__hint" id="national_id-hint">۱۰ رقم، بدون خط تیره. مقدار رمزنگاری و پوشیده ذخیره می‌شود.</p>
                            @endif
                            @error('national_id')
                                <p class="field__error" id="national_id-error">
                                    <x-icon name="alert" :size="14" />
                                    <span>{{ $message }}</span>
                                </p>
                            @enderror
                        </div>

                        <div class="field">
                            <label class="field__label" for="birth_date">تاریخ تولد (میلادی)</label>
                            <x-date-preview name="birth_date" :value="old('birth_date', $employee->birth_date?->format('Y-m-d'))">
                                <input
                                    id="birth_date"
                                    name="birth_date"
                                    type="date"
                                    class="input ltr @error('birth_date') is-invalid @enderror"
                                    value="{{ old('birth_date', $employee->birth_date?->format('Y-m-d')) }}"
                                    @input="iso = $event.target.value"
                                    @error('birth_date') aria-invalid="true" aria-describedby="birth_date-error" @enderror
                                >
                            </x-date-preview>
                            @error('birth_date')
                                <p class="field__error" id="birth_date-error">
                                    <x-icon name="alert" :size="14" />
                                    <span>{{ $message }}</span>
                                </p>
                            @enderror
                        </div>
                    </div>
                </fieldset>

                <fieldset class="form-section">
                    <legend class="form-section__title">همکاری</legend>

                    <div class="form-grid form-grid--2">
                        <div class="field">
                            <label class="field__label" for="employee_no">شمارهٔ کارمندی <span class="required-mark" aria-hidden="true">*</span></label>
                            <input
                                id="employee_no"
                                name="employee_no"
                                class="input ltr @error('employee_no') is-invalid @enderror"
                                value="{{ old('employee_no', $employee->employee_no) }}"
                                required
                                @error('employee_no') aria-invalid="true" aria-describedby="employee_no-error" @enderror
                            >
                            @error('employee_no')
                                <p class="field__error" id="employee_no-error">
                                    <x-icon name="alert" :size="14" />
                                    <span>{{ $message }}</span>
                                </p>
                            @enderror
                        </div>

                        <div class="field">
                            <label class="field__label" for="status">وضعیت <span class="required-mark" aria-hidden="true">*</span></label>
                            <select id="status" name="status" class="select @error('status') is-invalid @enderror" required
                                @error('status') aria-invalid="true" aria-describedby="status-error" @enderror>
                                <option value="active" @selected(old('status', $employee->status ?: 'active') === 'active')>فعال</option>
                                <option value="suspended" @selected(old('status', $employee->status) === 'suspended')>معلق</option>
                                <option value="terminated" @selected(old('status', $employee->status) === 'terminated')>پایان همکاری</option>
                            </select>
                            @error('status')
                                <p class="field__error" id="status-error">
                                    <x-icon name="alert" :size="14" />
                                    <span>{{ $message }}</span>
                                </p>
                            @enderror
                        </div>
                    </div>

                    <div class="form-grid form-grid--2">
                        <div class="field">
                            <label class="field__label" for="hire_date">تاریخ استخدام (میلادی) <span class="required-mark" aria-hidden="true">*</span></label>
                            <x-date-preview name="hire_date" :value="old('hire_date', $employee->hire_date?->format('Y-m-d'))">
                                <input
                                    id="hire_date"
                                    name="hire_date"
                                    type="date"
                                    class="input ltr @error('hire_date') is-invalid @enderror"
                                    value="{{ old('hire_date', $employee->hire_date?->format('Y-m-d')) }}"
                                    required
                                    @input="iso = $event.target.value"
                                    @error('hire_date') aria-invalid="true" aria-describedby="hire_date-error" @enderror
                                >
                            </x-date-preview>
                            @error('hire_date')
                                <p class="field__error" id="hire_date-error">
                                    <x-icon name="alert" :size="14" />
                                    <span>{{ $message }}</span>
                                </p>
                            @enderror
                        </div>

                        <div class="field">
                            <label class="field__label" for="termination_date">تاریخ پایان همکاری (میلادی)</label>
                            <x-date-preview name="termination_date" :value="old('termination_date', $employee->termination_date?->format('Y-m-d'))">
                                <input
                                    id="termination_date"
                                    name="termination_date"
                                    type="date"
                                    class="input ltr @error('termination_date') is-invalid @enderror"
                                    value="{{ old('termination_date', $employee->termination_date?->format('Y-m-d')) }}"
                                    @input="iso = $event.target.value"
                                    @error('termination_date') aria-invalid="true" aria-describedby="termination_date-error" @enderror
                                >
                            </x-date-preview>
                            @error('termination_date')
                                <p class="field__error" id="termination_date-error">
                                    <x-icon name="alert" :size="14" />
                                    <span>{{ $message }}</span>
                                </p>
                            @enderror
                        </div>
                    </div>
                </fieldset>

                <fieldset class="form-section">
                    <legend class="form-section__title">سازمان و بیمه</legend>

                    <div class="form-grid form-grid--2">
                        <div class="field">
                            <label class="field__label" for="branch_id">شعبه</label>
                            <select id="branch_id" name="branch_id" class="select @error('branch_id') is-invalid @enderror"
                                @error('branch_id') aria-invalid="true" aria-describedby="branch_id-error" @enderror>
                                <option value="">بدون شعبه</option>
                                @foreach ($branches as $branch)
                                    <option value="{{ $branch->id }}" @selected((string) old('branch_id', $employee->branch_id) === (string) $branch->id)>{{ $branch->name }}</option>
                                @endforeach
                            </select>
                            @error('branch_id')
                                <p class="field__error" id="branch_id-error">
                                    <x-icon name="alert" :size="14" />
                                    <span>{{ $message }}</span>
                                </p>
                            @enderror
                        </div>

                        <div class="field">
                            <label class="field__label" for="department_id">واحد سازمانی</label>
                            <select id="department_id" name="department_id" class="select @error('department_id') is-invalid @enderror"
                                @error('department_id') aria-invalid="true" aria-describedby="department_id-error" @enderror>
                                <option value="">بدون واحد</option>
                                @foreach ($departments as $department)
                                    <option value="{{ $department->id }}" @selected((string) old('department_id', $employee->department_id) === (string) $department->id)>{{ $department->name }}</option>
                                @endforeach
                            </select>
                            @error('department_id')
                                <p class="field__error" id="department_id-error">
                                    <x-icon name="alert" :size="14" />
                                    <span>{{ $message }}</span>
                                </p>
                            @enderror
                        </div>
                    </div>

                    <div class="form-grid form-grid--2">
                        <div class="field">
                            <label class="field__label" for="position_id">عنوان شغلی</label>
                            <select id="position_id" name="position_id" class="select @error('position_id') is-invalid @enderror"
                                @error('position_id') aria-invalid="true" aria-describedby="position_id-error" @enderror>
                                <option value="">بدون عنوان</option>
                                @foreach ($positions as $position)
                                    <option value="{{ $position->id }}" @selected((string) old('position_id', $employee->position_id) === (string) $position->id)>{{ $position->title }}</option>
                                @endforeach
                            </select>
                            @error('position_id')
                                <p class="field__error" id="position_id-error">
                                    <x-icon name="alert" :size="14" />
                                    <span>{{ $message }}</span>
                                </p>
                            @enderror
                        </div>

                        <div class="field">
                            <label class="field__label" for="insurance_number">شمارهٔ بیمه</label>
                            <input
                                id="insurance_number"
                                name="insurance_number"
                                class="input ltr @error('insurance_number') is-invalid @enderror"
                                value="{{ old('insurance_number', $employee->insurance_number) }}"
                                @error('insurance_number') aria-invalid="true" aria-describedby="insurance_number-error" @enderror
                            >
                            @error('insurance_number')
                                <p class="field__error" id="insurance_number-error">
                                    <x-icon name="alert" :size="14" />
                                    <span>{{ $message }}</span>
                                </p>
                            @enderror
                        </div>
                    </div>
                </fieldset>

                <fieldset class="form-section">
                    <legend class="form-section__title">اطلاعات بانکی</legend>

                    <div class="form-grid form-grid--2">
                        <div class="field">
                            <label class="field__label" for="bank_name">نام بانک</label>
                            <input
                                id="bank_name"
                                name="bank_name"
                                class="input @error('bank_name') is-invalid @enderror"
                                value="{{ old('bank_name', $employee->bank_name) }}"
                                maxlength="100"
                                @error('bank_name') aria-invalid="true" aria-describedby="bank_name-error" @enderror
                            >
                            @error('bank_name')
                                <p class="field__error" id="bank_name-error">
                                    <x-icon name="alert" :size="14" />
                                    <span>{{ $message }}</span>
                                </p>
                            @enderror
                        </div>

                        <div class="field">
                            <label class="field__label" for="bank_account">شماره حساب</label>
                            <input
                                id="bank_account"
                                name="bank_account"
                                inputmode="numeric"
                                autocomplete="off"
                                class="input ltr @error('bank_account') is-invalid @enderror"
                                placeholder="{{ $isEdit ? 'برای تغییر، شماره حساب جدید را وارد کنید' : '۶ تا ۲۰ رقم' }}"
                                aria-describedby="bank_account-hint @error('bank_account') bank_account-error @enderror"
                                @error('bank_account') aria-invalid="true" @enderror
                            >
                            @if ($isEdit)
                                <p class="field__hint" id="bank_account-hint">
                                    شماره حساب فعلی:
                                    <span class="ltr">{{ $employee->masked_bank_account ?? 'ثبت نشده' }}</span>
                                    — خالی بگذارید تا تغییر نکند.
                                </p>
                            @else
                                <p class="field__hint" id="bank_account-hint">رمزنگاری‌شده ذخیره می‌شود و فقط چهار رقم آخر نمایش داده می‌شود.</p>
                            @endif
                            @error('bank_account')
                                <p class="field__error" id="bank_account-error">
                                    <x-icon name="alert" :size="14" />
                                    <span>{{ $message }}</span>
                                </p>
                            @enderror
                        </div>
                    </div>

                    <div class="field">
                        <label class="field__label" for="sheba">شماره شبا (IR)</label>
                        <input
                            id="sheba"
                            name="sheba"
                            dir="ltr"
                            autocomplete="off"
                            maxlength="32"
                            class="input ltr @error('sheba') is-invalid @enderror"
                            placeholder="{{ $isEdit ? 'برای تغییر، شبا جدید را وارد کنید' : 'IR' . ' + ۲۴ رقم' }}"
                            aria-describedby="sheba-hint @error('sheba') sheba-error @enderror"
                            @error('sheba') aria-invalid="true" @enderror
                        >
                        @if ($isEdit)
                            <p class="field__hint" id="sheba-hint">
                                شبای فعلی:
                                <span class="ltr">{{ $employee->masked_sheba ?? 'ثبت نشده' }}</span>
                                — خالی بگذارید تا تغییر نکند.
                            </p>
                        @else
                            <p class="field__hint" id="sheba-hint">با پیشوند IR یا ۲۴ رقم بدون پیشوند؛ صحت رقم کنترل بررسی می‌شود.</p>
                        @endif
                        @error('sheba')
                            <p class="field__error" id="sheba-error">
                                <x-icon name="alert" :size="14" />
                                <span>{{ $message }}</span>
                            </p>
                        @enderror
                    </div>
                </fieldset>
            </div>

            <div class="card__footer">
                <div class="form-actions form-actions--flush">
                    <button type="submit" class="btn btn--primary" data-busy-label="در حال ذخیره…">
                        <x-icon name="check" :size="18" />
                        {{ $isEdit ? 'ذخیرهٔ تغییرات' : 'ثبت پرونده' }}
                    </button>
                    <a class="btn btn--ghost" href="{{ $isEdit ? route('employees.show', $employee) : route('employees.index') }}">انصراف</a>
                </div>
            </div>
        </form>

        <aside class="form-aside" aria-label="راهنمای پرونده">
            <section class="card">
                <div class="card__header">
                    <h2 class="card__title">
                        <x-icon name="info" :size="18" />
                        راهنمای پرونده
                    </h2>
                </div>
                <div class="card__body">
                    <ul class="status-list">
                        <li><x-icon name="lock" :size="16" /> کد ملی، شماره حساب و شبا رمزنگاری می‌شوند و فقط چهار رقم آخر نمایش داده می‌شود.</li>
                        <li><x-icon name="shield" :size="16" /> این رکورد فقط در محدودهٔ شرکت شما قابل مشاهده است.</li>
                        <li><x-icon name="activity" :size="16" /> هر تغییر در گزارش رویدادها ثبت می‌شود.</li>
                    </ul>
                </div>
            </section>

            <section class="card">
                <div class="card__header">
                    <h2 class="card__title">
                        <x-icon name="alert" :size="18" />
                        محدودیت نمونه
                    </h2>
                </div>
                <div class="card__body">
                    <p class="field__hint form-aside__note">
                        تاریخ‌ها در فرم به میلادی وارد می‌شوند و فقط در نمایش به شمسی تبدیل می‌شوند.
                        قرارداد، مزایا و مبالغ حقوق هنوز در پرونده وجود ندارد.
                    </p>
                </div>
            </section>
        </aside>
    </div>
@endsection
