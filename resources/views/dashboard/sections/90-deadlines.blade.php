@inject('deadlineService', \App\Services\Deadlines\DeadlineService::class)
@php $deadlineWidget = $deadlineService->dashboardWidget(auth()->user()); @endphp
@if ($deadlineWidget['can_view'])
    <section class="card" aria-labelledby="deadline-widget-title">
        <div class="card__header">
            <h2 class="card__title" id="deadline-widget-title">
                <x-icon name="calendar" :size="18" />
                مهلت‌های قانونی
            </h2>
            @if ($deadlineWidget['unread_notifications'] > 0)
                <span class="badge">اعلان خوانده‌نشده: <x-fa-num :value="$deadlineWidget['unread_notifications']" /></span>
            @endif
        </div>
        <div class="card__body">
            @if ($deadlineWidget['occurrences'] === [])
                <p>مهلت قانونی در انتظاری وجود ندارد.</p>
            @else
                <ul>
                    @foreach ($deadlineWidget['occurrences'] as $occurrence)
                        <li>
                            {{ $occurrence->label_fa }} —
                            <x-fa-num :value="\App\Support\Jalali::date($occurrence->due_date)" /> —
                            {{ $occurrence->isOverdue() ? 'گذشته از سررسید' : 'در انتظار' }}
                        </li>
                    @endforeach
                </ul>
            @endif
            <a class="text-link" href="{{ route('deadlines.index') }}">مشاهدهٔ مهلت‌ها</a>
            @if ($deadlineWidget['can_manage'])
                <a class="text-link" href="{{ route('deadlines.index') }}">همگام‌سازی مهلت‌ها</a>
            @endif
        </div>
    </section>
@endif
