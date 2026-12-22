@php
    $activeEmployees = (int) $employeeCounts->get('active', 0);
    $steps = [
        ['title' => 'ساختار سازمانی', 'hint' => $branchCount.' شعبه · '.$departmentCount.' واحد · '.$positionCount.' عنوان شغلی', 'done' => $branchCount > 0, 'url' => route('organization.index')],
        ['title' => 'پروندهٔ کارمندان', 'hint' => $employeeCounts->sum().' پرونده ثبت شده', 'done' => $employeeCounts->isNotEmpty(), 'url' => route('employees.index')],
        ['title' => 'قرارداد و مزایای تاریخ‌دار', 'hint' => 'قرارداد و مزایای تاریخ‌دار در نسخهٔ نمونه پیاده‌سازی شده است', 'done' => true, 'url' => null],
        ['title' => 'بستهٔ قواعد تأییدشده', 'hint' => 'بدون تأیید حسابدار، هیچ محاسبه‌ای مجاز نیست', 'done' => false, 'url' => null],
        ['title' => 'دورهٔ حقوق و تأیید', 'hint' => 'پس از تکمیل قواعد', 'done' => false, 'url' => null],
    ];
    $doneSteps = collect($steps)->where('done', true)->count();
    $progress = (int) round($doneSteps / count($steps) * 100);
    $nextStep = collect($steps)->first(fn ($step) => ! $step['done']);
@endphp

<section class="card" aria-labelledby="readiness-title">
    <div class="card__header">
        <h2 class="card__title" id="readiness-title">
            <x-icon name="check" :size="18" />
            مسیر آماده‌سازی
        </h2>
        <span class="card__meta"><x-fa-num :value="$doneSteps" /> از <x-fa-num :value="count($steps)" /> گام</span>
    </div>
    <div class="card__body">
        <div class="progress-block progress-block--spaced">
            <div class="progress-block__head">
                <span>پیشرفت پایهٔ داده</span>
                <span><x-fa-num :value="$progress" />٪</span>
            </div>
            <div class="progress" role="progressbar" aria-valuemin="0" aria-valuemax="100"
                aria-valuenow="{{ $progress }}" aria-label="پیشرفت آماده‌سازی پایه">
                <div class="progress__bar" style="inline-size: {{ $progress }}%;"></div>
            </div>
        </div>

        <ol class="stepper">
            @foreach ($steps as $index => $step)
                <li @class([
                    'stepper__item',
                    'is-done' => $step['done'],
                    'is-current' => ! $step['done'] && $index === $doneSteps,
                ])>
                    <span class="stepper__mark" aria-hidden="true">
                        @if ($step['done'])
                            <x-icon name="check" :size="14" />
                        @else
                            <x-fa-num :value="$index + 1" />
                        @endif
                    </span>
                    <span class="stepper__body">
                        <span class="stepper__title">{{ $step['title'] }}</span>
                        <span class="stepper__hint">{{ $step['hint'] }}</span>
                    </span>
                    @if ($step['url'])
                        <a class="text-link stepper__action" href="{{ $step['url'] }}">
                            مشاهده
                            <x-icon name="chevron-left" :size="14" />
                        </a>
                    @endif
                </li>
            @endforeach
        </ol>

        @if ($nextStep)
            <div class="next-step">
                <span class="next-step__icon" aria-hidden="true"><x-icon name="activity" :size="20" /></span>
                <span class="next-step__text">
                    <span class="next-step__label">گام بعدی</span>
                    <span class="next-step__title">{{ $nextStep['title'] }}</span>
                    <span class="next-step__hint">{{ $nextStep['hint'] }}</span>
                </span>
                @if ($nextStep['url'])
                    <a class="btn btn--secondary btn--sm" href="{{ $nextStep['url'] }}">
                        مشاهده
                        <x-icon name="chevron-left" :size="14" />
                    </a>
                @endif
            </div>
        @endif
    </div>
</section>
