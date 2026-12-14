@extends('layouts.app')

@section('title', 'کاربران — کابین')

@section('content')
    <div class="page-header">
        <div class="page-header__text">
            <h1>کاربران</h1>
            <p class="page-header__description">
                حساب‌های کاربری همین شرکت. فقط مالک کسب‌وکار می‌تواند کاربر تازه بسازد یا حساب را غیرفعال و دوباره فعال کند.
            </p>
        </div>
        <div class="page-header__actions">
            @can('create', App\Models\User::class)
                <a class="btn btn--primary" href="{{ route('settings.users.create') }}">
                    <x-icon name="plus" :size="18" />
                    افزودن کاربر
                </a>
            @endcan
        </div>
    </div>

    @include('partials.errors')

    @if ($users->isEmpty())
        <div class="empty-state">
            <span class="empty-state__icon"><x-icon name="users" :size="22" /></span>
            <h2>هنوز کاربری ثبت نشده است</h2>
            <p>نخستین کاربر را با نقش مشخص ایجاد کنید؛ نقش‌ها دسترسی‌ها را سمت سرور محدود می‌کنند.</p>
            @can('create', App\Models\User::class)
                <div class="empty-state__actions">
                    <a class="btn btn--primary" href="{{ route('settings.users.create') }}">
                        <x-icon name="plus" :size="18" />
                        افزودن کاربر
                    </a>
                </div>
            @endcan
        </div>
    @else
        <div class="table-surface" x-data="{}">
            <div class="table-toolbar">
                <h2 class="table-toolbar__title">
                    <x-icon name="users" :size="16" />
                    کاربران شرکت
                    <span class="count-pill"><x-fa-num :value="$users->total()" /></span>
                </h2>
                <span class="card__meta">فقط کاربران همین شرکت نمایش داده می‌شوند</span>
            </div>

            <div class="table-wrap">
                <table class="data-table" role="table">
                    <caption class="visually-hidden">کاربران شرکت</caption>
                    <thead>
                        <tr role="row">
                            <th scope="col" role="columnheader">کاربر</th>
                            <th scope="col" role="columnheader">نقش</th>
                            <th scope="col" role="columnheader">وضعیت</th>
                            <th scope="col" role="columnheader">آخرین ورود</th>
                            <th scope="col" role="columnheader">عملیات</th>
                        </tr>
                    </thead>
                    <tbody>
                        @foreach ($users as $user)
                            <tr role="row">
                                <td role="cell">
                                    <span class="cell-label">کاربر</span>
                                    <span class="cell-primary">
                                        <span class="cell-primary__title">
                                            {{ $user->name }}
                                            @if ($user->id === auth()->id())
                                                <span class="muted">(شما)</span>
                                            @endif
                                        </span>
                                        <span class="cell-primary__meta ltr">{{ $user->email }}</span>
                                    </span>
                                </td>
                                <td role="cell">
                                    <span class="cell-label">نقش</span>
                                    <span>{{ $user->roleLabel() }}</span>
                                </td>
                                <td role="cell">
                                    <span class="cell-label">وضعیت</span>
                                    <x-status-badge :status="$user->status" />
                                </td>
                                <td role="cell">
                                    <span class="cell-label">آخرین ورود</span>
                                    @if ($user->last_login_at)
                                        <span class="ltr"><x-fa-num :value="\App\Support\Jalali::dateTime($user->last_login_at)" /></span>
                                    @else
                                        <span class="muted">—</span>
                                    @endif
                                </td>
                                <td role="cell" class="table-actions-cell">
                                    <span class="cell-label">عملیات</span>
                                    @if ($user->id === auth()->id())
                                        <span class="muted">حساب شما</span>
                                    @else
                                        <span class="table-actions">
                                            @can('deactivate', $user)
                                                <form
                                                    method="POST"
                                                    action="{{ route('settings.users.deactivate', $user) }}"
                                                    @submit="if (!window.confirm(@js('حساب «'.$user->name.'» غیرفعال شود؟ نشست‌های فعال آن بسته می‌شود.'))) $event.preventDefault()"
                                                >
                                                    @csrf
                                                    <button type="submit" class="text-link">غیرفعال‌سازی</button>
                                                </form>
                                            @else
                                                @can('activate', $user)
                                                    <form method="POST" action="{{ route('settings.users.activate', $user) }}">
                                                        @csrf
                                                        <button type="submit" class="text-link">فعال‌سازی</button>
                                                    </form>
                                                @else
                                                    <span class="muted">—</span>
                                                @endcan
                                            @endcan
                                        </span>
                                    @endif
                                </td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>

            <div class="table-footer">
                @include('partials.pagination', ['paginator' => $users])
            </div>
        </div>
    @endif
@endsection
