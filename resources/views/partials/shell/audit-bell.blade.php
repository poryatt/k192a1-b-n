@if ($shellUser?->can('audit.view'))
<div class="notif" x-data="{ open: false }" @keydown.escape.window="open = false">
    <button
        type="button"
        class="icon-button notif__btn"
        @click="open = !open"
        :aria-expanded="open ? 'true' : 'false'"
        aria-haspopup="true"
        aria-label="اعلان‌ها"
        title="اعلان‌ها"
    >
        <x-icon name="bell" :size="19" />
        @if ($shellTodayCount > 0)
            <span class="notif__badge"><x-fa-num :value="$shellTodayCount" /></span>
        @endif
    </button>
    <div
        class="notif__panel"
        x-show="open"
        x-cloak
        x-transition:enter="motion-pop-enter"
        x-transition:enter-start="motion-pop-enter-start"
        x-transition:enter-end="motion-pop-enter-end"
        x-transition:leave="motion-pop-leave"
        x-transition:leave-start="motion-pop-leave-start"
        x-transition:leave-end="motion-pop-leave-end"
        @click.outside="open = false"
        role="region"
        aria-label="آخرین رویدادها"
    >
        <div class="notif__head">
            <x-icon name="bell" :size="17" />
            <span>آخرین رویدادها</span>
            @if ($shellTodayCount > 0)
                <span class="count-pill"><x-fa-num :value="$shellTodayCount" /> امروز</span>
            @endif
        </div>
        @if ($shellNotifications->isNotEmpty())
            <ul class="notif__list">
                @foreach ($shellNotifications as $shellLog)
                    <li class="notif__item">
                        <span class="notif__dot" aria-hidden="true"></span>
                        <span class="notif__body">
                            <span class="notif__title"><x-audit-action :action="$shellLog->action" :label="$shellAuditMap['actions'][$shellLog->action] ?? null" /></span>
                            <span class="notif__meta"><time datetime="{{ $shellLog->created_at->toIso8601String() }}"><x-fa-num :value="\App\Support\Jalali::dateTime($shellLog->created_at)" /></time> · {{ $shellLog->user_id === auth()->id() ? 'شما' : 'کاربر' }}</span>
                        </span>
                    </li>
                @endforeach
            </ul>
        @else
            <p class="notif__empty">اعلان تازه‌ای نیست.</p>
        @endif
        @if ($shellUser?->can('audit.view'))
            <div class="notif__foot">
                <a class="text-link" href="{{ route('audit.index') }}">همهٔ رویدادها<x-icon name="chevron-left" :size="14" /></a>
            </div>
        @endif
    </div>
</div>
@endif
