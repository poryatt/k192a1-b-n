@props(['code', 'title', 'description' => null, 'icon' => 'alert', 'priority' => 'primary'])

<div class="page-header">
    <div class="page-header__text">
        <span class="env-pill env-pill--start">
            <span class="env-pill__dot" aria-hidden="true"></span>
            خطای {{ $code }}
        </span>
        <h1>{{ $title }}</h1>
        @if ($description)
            <p class="page-header__description">{{ $description }}</p>
        @endif
    </div>
</div>

<div class="empty-state">
    <span class="empty-state__icon"><x-icon :name="$icon" :size="22" /></span>
    {{ $slot }}
</div>
