@props(['name' => 'date', 'value' => null, 'label' => null])

@php
    $initial = $value ?: '';
@endphp

<div
    x-data="{
        iso: @js($initial),
        get persian() {
            if (!this.iso) return '';
            const d = new Date(this.iso + 'T00:00:00');
            if (Number.isNaN(d.getTime())) return '';
            try {
                return new Intl.DateTimeFormat('fa-IR-u-ca-persian', { dateStyle: 'long' }).format(d);
            } catch (error) {
                return '';
            }
        }
    }"
    class="date-field"
>
    {{ $slot }}
    <p class="field__hint date-field__preview" aria-live="polite">
        <template x-if="persian"><span>معادل شمسی: <span x-text="persian"></span></span></template>
        <template x-if="!persian"><span class="date-field__fallback">معادل شمسی پس از انتخاب تاریخ نمایش داده می‌شود.</span></template>
    </p>
</div>
