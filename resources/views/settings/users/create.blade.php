@extends('layouts.app')

@section('title', 'افزودن کاربر — کابین')

@section('content')
    <nav class="breadcrumb" aria-label="مسیر صفحه">
        <a href="{{ route('settings.users.index') }}">کاربران</a>
        <x-icon name="chevron-left" :size="14" />
        <span aria-current="page">افزودن</span>
    </nav>

    <div class="page-header">
        <div class="page-header__text">
            <h1>افزودن کاربر</h1>
            <p class="page-header__description">
                کاربر به همین شرکت متصل می‌شود و فقط دسترسی‌های نقش انتخاب‌شده را دارد. فیلدهای ستاره‌دار الزامی‌اند.
            </p>
        </div>
    </div>

    @include('partials.errors', ['linkFields' => true])

    <div class="form-layout">
        <form method="POST" action="{{ route('settings.users.store') }}" class="card" novalidate x-data="{ show: false }">
            @csrf

            <div class="card__body form">
                <fieldset class="form-section">
                    <legend class="form-section__head">
                        <span class="form-section__icon"><x-icon name="user" :size="18" /></span>
                        <span class="form-section__text">
                            <span class="form-section__title">هویت و ورود</span>
                            <span class="form-section__hint">نام و ایمیل برای ورود و نمایش در گزارش رویدادها استفاده می‌شود.</span>
                        </span>
                    </legend>

                    <div class="form-grid form-grid--2">
                        <div class="field">
                            <label class="field__label" for="name">نام کاربر <span class="required-mark" aria-hidden="true">*</span></label>
                            <input
                                id="name"
                                type="text"
                                name="name"
                                value="{{ old('name') }}"
                                class="input @class(['is-invalid' => $errors->has('name')])"
                                autocomplete="name"
                                required
                                @if ($errors->has('name')) aria-invalid="true" aria-describedby="name-error" @endif
                            >
                            @error('name')
                                <p class="field__error" id="name-error"><x-icon name="alert" :size="14" /><span>{{ $message }}</span></p>
                            @enderror
                        </div>

                        <div class="field">
                            <label class="field__label" for="email">ایمیل <span class="required-mark" aria-hidden="true">*</span></label>
                            <input
                                id="email"
                                type="email"
                                name="email"
                                value="{{ old('email') }}"
                                class="input ltr @class(['is-invalid' => $errors->has('email')])"
                                autocomplete="email"
                                inputmode="email"
                                required
                                @if ($errors->has('email')) aria-invalid="true" aria-describedby="email-error" @endif
                            >
                            @error('email')
                                <p class="field__error" id="email-error"><x-icon name="alert" :size="14" /><span>{{ $message }}</span></p>
                            @enderror
                        </div>

                        <div class="field">
                            <label class="field__label" for="role">نقش <span class="required-mark" aria-hidden="true">*</span></label>
                            <select
                                id="role"
                                name="role"
                                class="select @class(['is-invalid' => $errors->has('role')])"
                                required
                                @if ($errors->has('role')) aria-invalid="true" aria-describedby="role-error" @endif
                            >
                                @foreach ($roles as $value => $label)
                                    <option value="{{ $value }}" @selected(old('role', 'accountant') === $value)>{{ $label }}</option>
                                @endforeach
                            </select>
                            @error('role')
                                <p class="field__error" id="role-error"><x-icon name="alert" :size="14" /><span>{{ $message }}</span></p>
                            @enderror
                        </div>
                    </div>
                </fieldset>

                <fieldset class="form-section">
                    <legend class="form-section__head">
                        <span class="form-section__icon"><x-icon name="lock" :size="18" /></span>
                        <span class="form-section__text">
                            <span class="form-section__title">رمز عبور نخستین</span>
                            <span class="form-section__hint">حداقل ۱۲ نویسه، شامل حرف، رقم و نویسهٔ ویژه. رمز عبور در گزارش رویدادها ثبت نمی‌شود.</span>
                        </span>
                    </legend>

                    <div class="form-grid form-grid--2">
                        <div class="field">
                            <label class="field__label" for="password">رمز عبور <span class="required-mark" aria-hidden="true">*</span></label>
                            <input
                                id="password"
                                type="password"
                                name="password"
                                class="input ltr @class(['is-invalid' => $errors->has('password')])"
                                autocomplete="new-password"
                                required
                                x-bind:type="show ? 'text' : 'password'"
                                @if ($errors->has('password')) aria-invalid="true" aria-describedby="password-error" @endif
                            >
                            @error('password')
                                <p class="field__error" id="password-error"><x-icon name="alert" :size="14" /><span>{{ $message }}</span></p>
                            @enderror
                        </div>

                        <div class="field">
                            <label class="field__label" for="password_confirmation">تکرار رمز عبور <span class="required-mark" aria-hidden="true">*</span></label>
                            <input
                                id="password_confirmation"
                                type="password"
                                name="password_confirmation"
                                class="input ltr"
                                autocomplete="new-password"
                                required
                                x-bind:type="show ? 'text' : 'password'"
                            >
                        </div>
                    </div>

                    <div class="form-check">
                        <input type="checkbox" id="show-password" x-model="show">
                        <label for="show-password">نمایش رمزهای عبور</label>
                    </div>
                </fieldset>

                <div class="form-actions">
                    <button type="submit" class="btn btn--primary" data-busy-label="در حال ایجاد…">
                        <x-icon name="plus" :size="18" />
                        ایجاد کاربر
                    </button>
                    <a class="btn btn--ghost" href="{{ route('settings.users.index') }}">انصراف</a>
                </div>
            </div>
        </form>

        <aside class="form-aside" aria-label="راهنمای نقش‌ها">
            <section class="card">
                <div class="card__header">
                    <h2 class="card__title">
                        <x-icon name="shield" :size="18" />
                        راهنمای نقش‌ها
                    </h2>
                </div>
                <div class="card__body">
                    <p><strong>مالک کسب‌وکار:</strong> مدیریت سازمان، کارمندان، قراردادها، مزایا، تنظیمات شرکت، کاربران و مشاهدهٔ گزارش رویدادها.</p>
                    <p><strong>منابع انسانی:</strong> مشاهدهٔ سازمان و مدیریت کارمندان، قراردادها و مزایا؛ بدون تنظیمات شرکت، کاربران یا گزارش رویدادها.</p>
                    <p><strong>حسابدار:</strong> مشاهدهٔ سازمان، کارمندان، قراردادها، مزایا و گزارش رویدادها؛ فقط خواندنی و بدون امکان ثبت تغییر.</p>
                </div>
            </section>

            <section class="card">
                <div class="card__body">
                    <p class="field__hint">
                        غیرفعال‌سازی کاربر فوری است: نشست‌های فعال بسته می‌شود، «مرا به خاطر بسپار» پاک می‌شود و ورود بعدی رد می‌شود.
                        تمام رویدادهای ایجاد، غیرفعال‌سازی و فعال‌سازی در گزارش فقط-خواندنی ثبت می‌شوند.
                    </p>
                </div>
            </section>
        </aside>
    </div>
@endsection
