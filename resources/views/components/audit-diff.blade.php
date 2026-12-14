@props(['before' => null, 'after' => null, 'fields' => [], 'sensitive' => []])

@php
    $before = is_array($before) ? $before : [];
    $after = is_array($after) ? $after : [];
    $keys = array_values(array_filter(
        array_unique(array_merge(array_keys($before), array_keys($after))),
        fn ($key) => ($before[$key] ?? null) != ($after[$key] ?? null),
    ));

    $faDigits = fn (string $value): string => strtr($value, [
        '0' => '۰', '1' => '۱', '2' => '۲', '3' => '۳', '4' => '۴',
        '5' => '۵', '6' => '۶', '7' => '۷', '8' => '۸', '9' => '۹',
    ]);

    $statuses = [
        'active' => 'فعال',
        'suspended' => 'معلق',
        'terminated' => 'پایان همکاری',
    ];

    $format = function ($value, string $key) use ($sensitive, $statuses, $faDigits) {
        if (in_array($key, $sensitive, true)) {
            return 'پوشیده';
        }
        if ($value === null || $value === '') {
            return '—';
        }
        if (is_bool($value)) {
            return $value ? 'بله' : 'خیر';
        }
        if (is_array($value)) {
            return json_encode($value, JSON_UNESCAPED_UNICODE);
        }
        $string = (string) $value;

        if ($key === 'status' && isset($statuses[$string])) {
            return $statuses[$string];
        }

        if (preg_match('/^\d{4}-\d{2}-\d{2}([T ].*)?$/', $string)) {
            try {
                return $faDigits((string) \App\Support\Jalali::date(\Illuminate\Support\Carbon::parse($string)));
            } catch (\Throwable) {
                return $string;
            }
        }

        return $string;
    };
@endphp

@if ($keys !== [])
    <table class="diff-table">
        <caption class="visually-hidden">تغییرات قبل و بعد</caption>
        <thead>
            <tr>
                <th scope="col">فیلد</th>
                <th scope="col">قبل</th>
                <th scope="col">بعد</th>
            </tr>
        </thead>
        <tbody>
            @foreach ($keys as $key)
                <tr>
                    <th scope="row">{{ $fields[$key] ?? $key }}</th>
                    <td><span class="cell-label">قبل</span><span>{{ $format($before[$key] ?? null, $key) }}</span></td>
                    <td><span class="cell-label">بعد</span><span>{{ $format($after[$key] ?? null, $key) }}</span></td>
                </tr>
            @endforeach
        </tbody>
    </table>
@else
    <p class="field__hint">در این رویداد مقدار قابل‌مقایسه‌ای تغییر نکرده است.</p>
@endif
