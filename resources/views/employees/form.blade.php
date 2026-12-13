@extends('layouts.app')

@section('title', $employee->exists ? 'ویرایش کارمند — کابین' : 'افزودن کارمند — کابین')

@section('content')
    @php
        $isEdit = $employee->exists;
        $action = $isEdit ? route('employees.update', $employee) : route('employees.store');
    @endphp

    <nav class="breadcrumb" aria-label="مسیر صفحه">
        <a href="{{ route('employees.index') }}">کارمندان</a>
        <span aria-hidden="true">/</span>
        <span aria-current="page">{{ $isEdit ? 'ویرایش' : 'افزودن' }}</span>
    </nav>

    <div class="page-head">
        <h1>{{ $isEdit ? 'ویرایش پروندهٔ '.$employee->full_name : 'افزودن کارمند' }}</h1>
        <p class="lead">فیلدهای ستاره‌دار الزامی‌اند. تاریخ‌ها را میلادی وارد کنید؛ نمایش شمسی است.</p>
    </div>

    @include('partials.errors')

    <form method="POST" action="{{ $action }}" class="form card" novalidate>
        @csrf
        @if ($isEdit)
            @method('PUT')
        @endif

        <fieldset class="form-section">
            <legend>هویت</legend>

            <div class="form-row">
                <div class="form-field">
                    <label for="first_name">نام <span aria-hidden="true">*</span></label>
                    <input id="first_name" name="first_name" value="{{ old('first_name', $employee->first_name) }}"
                        class="@error('first_name') is-invalid @enderror" required aria-describedby="@error('first_name') first_name-error @enderror">
                    @error('first_name')
                        <p class="field-error" id="first_name-error">{{ $message }}</p>
                    @enderror
                </div>

                <div class="form-field">
                    <label for="last_name">نام خانوادگی <span aria-hidden="true">*</span></label>
                    <input id="last_name" name="last_name" value="{{ old('last_name', $employee->last_name) }}"
                        class="@error('last_name') is-invalid @enderror" required>
                    @error('last_name')
                        <p class="field-error">{{ $message }}</p>
                    @enderror
                </div>
            </div>

            <div class="form-row">
                <div class="form-field">
                    <label for="national_id">کد ملی {{ $isEdit ? '' : '*' }}</label>
                    <input id="national_id" name="national_id" inputmode="numeric" maxlength="10"
                        class="ltr @error('national_id') is-invalid @enderror"
                        placeholder="{{ $isEdit ? 'برای تغییر، کد ملی جدید را وارد کنید' : '۱۰ رقم' }}">
                    @if ($isEdit)
                        <p class="form-hint">کد ملی فعلی: <span class="ltr">{{ $employee->masked_national_id }}</span> — خالی بگذارید تا تغییر نکند.</p>
                    @endif
                    @error('national_id')
                        <p class="field-error">{{ $message }}</p>
                    @enderror
                </div>

                <div class="form-field">
                    <label for="employee_no">شمارهٔ کارمندی <span aria-hidden="true">*</span></label>
                    <input id="employee_no" name="employee_no" class="ltr @error('employee_no') is-invalid @enderror"
                        value="{{ old('employee_no', $employee->employee_no) }}" required>
                    @error('employee_no')
                        <p class="field-error">{{ $message }}</p>
                    @enderror
                </div>
            </div>

            <div class="form-row">
                <div class="form-field">
                    <label for="birth_date">تاریخ تولد (میلادی)</label>
                    <input id="birth_date" name="birth_date" type="date" class="ltr"
                        value="{{ old('birth_date', $employee->birth_date?->format('Y-m-d')) }}">
                    @error('birth_date')
                        <p class="field-error">{{ $message }}</p>
                    @enderror
                </div>

                <div class="form-field">
                    <label for="insurance_number">شمارهٔ بیمه</label>
                    <input id="insurance_number" name="insurance_number" class="ltr"
                        value="{{ old('insurance_number', $employee->insurance_number) }}">
                    @error('insurance_number')
                        <p class="field-error">{{ $message }}</p>
                    @enderror
                </div>
            </div>
        </fieldset>

        <fieldset class="form-section">
            <legend>همکاری</legend>

            <div class="form-row">
                <div class="form-field">
                    <label for="hire_date">تاریخ استخدام (میلادی) <span aria-hidden="true">*</span></label>
                    <input id="hire_date" name="hire_date" type="date" class="ltr @error('hire_date') is-invalid @enderror"
                        value="{{ old('hire_date', $employee->hire_date?->format('Y-m-d')) }}" required>
                    @error('hire_date')
                        <p class="field-error">{{ $message }}</p>
                    @enderror
                </div>

                <div class="form-field">
                    <label for="termination_date">تاریخ پایان همکاری (میلادی)</label>
                    <input id="termination_date" name="termination_date" type="date" class="ltr"
                        value="{{ old('termination_date', $employee->termination_date?->format('Y-m-d')) }}">
                    @error('termination_date')
                        <p class="field-error">{{ $message }}</p>
                    @enderror
                </div>
            </div>

            <div class="form-row">
                <div class="form-field">
                    <label for="status">وضعیت <span aria-hidden="true">*</span></label>
                    <select id="status" name="status" required>
                        <option value="active" @selected(old('status', $employee->status ?: 'active') === 'active')>فعال</option>
                        <option value="suspended" @selected(old('status', $employee->status) === 'suspended')>معلق</option>
                        <option value="terminated" @selected(old('status', $employee->status) === 'terminated')>پایان همکاری</option>
                    </select>
                    @error('status')
                        <p class="field-error">{{ $message }}</p>
                    @enderror
                </div>

                <div class="form-field">
                    <label for="branch_id">شعبه</label>
                    <select id="branch_id" name="branch_id">
                        <option value="">بدون شعبه</option>
                        @foreach ($branches as $branch)
                            <option value="{{ $branch->id }}" @selected((string) old('branch_id', $employee->branch_id) === (string) $branch->id)>{{ $branch->name }}</option>
                        @endforeach
                    </select>
                    @error('branch_id')
                        <p class="field-error">{{ $message }}</p>
                    @enderror
                </div>
            </div>

            <div class="form-row">
                <div class="form-field">
                    <label for="department_id">واحد سازمانی</label>
                    <select id="department_id" name="department_id">
                        <option value="">بدون واحد</option>
                        @foreach ($departments as $department)
                            <option value="{{ $department->id }}" @selected((string) old('department_id', $employee->department_id) === (string) $department->id)>{{ $department->name }}</option>
                        @endforeach
                    </select>
                    @error('department_id')
                        <p class="field-error">{{ $message }}</p>
                    @enderror
                </div>

                <div class="form-field">
                    <label for="position_id">عنوان شغلی</label>
                    <select id="position_id" name="position_id">
                        <option value="">بدون عنوان</option>
                        @foreach ($positions as $position)
                            <option value="{{ $position->id }}" @selected((string) old('position_id', $employee->position_id) === (string) $position->id)>{{ $position->title }}</option>
                        @endforeach
                    </select>
                    @error('position_id')
                        <p class="field-error">{{ $message }}</p>
                    @enderror
                </div>
            </div>
        </fieldset>

        <div class="button-row">
            <button type="submit" class="btn btn--primary">{{ $isEdit ? 'ذخیرهٔ تغییرات' : 'ثبت پرونده' }}</button>
            <a class="btn btn--quiet" href="{{ $isEdit ? route('employees.show', $employee) : route('employees.index') }}">انصراف</a>
        </div>
    </form>
@endsection
