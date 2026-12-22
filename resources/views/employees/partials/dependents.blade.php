<section class="card" id="dependents" aria-labelledby="dependents-title">
    <div class="card__header">
        <h2 class="card__title" id="dependents-title">
            <x-icon name="users" :size="18" />
            وابستگان تحت تکفل
            <span class="count-pill"><x-fa-num :value="$employee->dependents->count()" /></span>
        </h2>
    </div>

    <div class="card__body">
        @if ($employee->dependents->isEmpty())
            <div class="empty-state empty-state--flush">
                <p>برای این کارمند وابسته‌ای ثبت نشده است.</p>
            </div>
        @else
            <div class="table-wrap">
                <table class="data-table" role="table">
                    <caption class="visually-hidden">وابستگان تحت تکفل</caption>
                    <thead>
                        <tr role="row">
                            <th scope="col" role="columnheader">نام</th>
                            <th scope="col" role="columnheader">نسبت</th>
                            <th scope="col" role="columnheader">کد ملی</th>
                            <th scope="col" role="columnheader">تاریخ تولد</th>
                            <th scope="col" role="columnheader">مشمول بیمه</th>
                            <th scope="col" role="columnheader">عملیات</th>
                        </tr>
                    </thead>
                    <tbody>
                        @foreach ($employee->dependents as $dependent)
                            @can('view', $dependent)
                                <tr role="row">
                                    <td role="cell"><span class="cell-label">نام</span>{{ $dependent->name }}</td>
                                    <td role="cell"><span class="cell-label">نسبت</span>{{ \App\Models\Dependent::RELATIONS[$dependent->relation] ?? $dependent->relation }}</td>
                                    <td role="cell">
                                        <span class="cell-label">کد ملی</span>
                                        <span class="ltr">{{ $dependent->masked_national_id ?? '—' }}</span>
                                    </td>
                                    <td role="cell">
                                        <span class="cell-label">تاریخ تولد</span>
                                        @php($birth = \App\Support\Jalali::date($dependent->birth_date))
                                        @if ($birth)
                                            <x-fa-num :value="$birth" />
                                        @else
                                            —
                                        @endif
                                    </td>
                                    <td role="cell"><span class="cell-label">مشمول بیمه</span>{{ $dependent->is_insured ? 'بله' : 'خیر' }}</td>
                                    <td role="cell" class="table-actions-cell">
                                        <span class="cell-label">عملیات</span>
                                        <div class="table-actions">
                                            @can('update', $employee)
                                                <details class="inline-editor">
                                                    <summary class="text-link">ویرایش</summary>
                                                    <form method="POST" action="{{ route('dependents.update', [$employee, $dependent]) }}" class="form">
                                                        @csrf
                                                        @method('PUT')
                                                        <div class="field">
                                                            <label class="field__label" for="dep-name-{{ $dependent->id }}">نام</label>
                                                            <input id="dep-name-{{ $dependent->id }}" name="name" class="input" value="{{ $dependent->name }}" required maxlength="150">
                                                        </div>
                                                        <div class="field">
                                                            <label class="field__label" for="dep-relation-{{ $dependent->id }}">نسبت</label>
                                                            <select id="dep-relation-{{ $dependent->id }}" name="relation" class="select">
                                                                @foreach (\App\Models\Dependent::RELATIONS as $value => $label)
                                                                    <option value="{{ $value }}" @selected($dependent->relation === $value)>{{ $label }}</option>
                                                                @endforeach
                                                            </select>
                                                        </div>
                                                        <div class="field">
                                                            <label class="field__label" for="dep-nid-{{ $dependent->id }}">کد ملی</label>
                                                            <input id="dep-nid-{{ $dependent->id }}" name="national_id" class="input ltr" inputmode="numeric" placeholder="خالی = بدون تغییر" maxlength="12">
                                                        </div>
                                                        <div class="field">
                                                            <label class="field__label" for="dep-birth-{{ $dependent->id }}">تاریخ تولد</label>
                                                            <input id="dep-birth-{{ $dependent->id }}" name="birth_date" type="date" class="input ltr" value="{{ $dependent->birth_date?->format('Y-m-d') }}">
                                                        </div>
                                                        <label class="field__check">
                                                            <input type="checkbox" name="is_insured" value="1" @checked($dependent->is_insured)>
                                                            <span>مشمول بیمه</span>
                                                        </label>
                                                        <button type="submit" class="btn btn--secondary btn--sm">ذخیره</button>
                                                    </form>
                                                </details>
                                                <form method="POST" action="{{ route('dependents.destroy', [$employee, $dependent]) }}" onsubmit="return confirm('این وابسته حذف شود؟');">
                                                    @csrf
                                                    @method('DELETE')
                                                    <button type="submit" class="text-link text-link--danger">حذف</button>
                                                </form>
                                            @endcan
                                        </div>
                                    </td>
                                </tr>
                            @endcan
                        @endforeach
                    </tbody>
                </table>
            </div>
        @endif

        @can('update', $employee)
            <hr class="divider">
            <h3>افزودن وابسته</h3>
            @error('dependents')<p class="field__error">{{ $message }}</p>@enderror
            <form method="POST" action="{{ route('dependents.store', $employee) }}" class="form">
                @csrf
                <div class="form-grid form-grid--2">
                    <div class="field">
                        <label class="field__label" for="dependent_name">نام و نام خانوادگی</label>
                        <input id="dependent_name" name="name" class="input @error('name') is-invalid @enderror" value="{{ old('name') }}" required maxlength="150">
                        @error('name')<p class="field__error">{{ $message }}</p>@enderror
                    </div>
                    <div class="field">
                        <label class="field__label" for="dependent_relation">نسبت</label>
                        <select id="dependent_relation" name="relation" class="select @error('relation') is-invalid @enderror">
                            @foreach (\App\Models\Dependent::RELATIONS as $value => $label)
                                <option value="{{ $value }}" @selected(old('relation') === $value)>{{ $label }}</option>
                            @endforeach
                        </select>
                        @error('relation')<p class="field__error">{{ $message }}</p>@enderror
                    </div>
                    <div class="field">
                        <label class="field__label" for="dependent_national_id">کد ملی</label>
                        <input id="dependent_national_id" name="national_id" class="input ltr @error('national_id') is-invalid @enderror" inputmode="numeric" maxlength="12">
                        @error('national_id')<p class="field__error">{{ $message }}</p>@enderror
                    </div>
                    <div class="field">
                        <label class="field__label" for="dependent_birth_date">تاریخ تولد</label>
                        <input id="dependent_birth_date" name="birth_date" type="date" class="input ltr @error('birth_date') is-invalid @enderror" value="{{ old('birth_date') }}">
                        @error('birth_date')<p class="field__error">{{ $message }}</p>@enderror
                    </div>
                </div>
                <label class="field__check">
                    <input type="checkbox" name="is_insured" value="1" @checked(old('is_insured'))>
                    <span>مشمول بیمه تکمیلی/تأمین اجتماعی</span>
                </label>
                <button type="submit" class="btn btn--secondary">افزودن وابسته</button>
            </form>
        @endcan
    </div>
</section>
