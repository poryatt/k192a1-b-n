@props(['value' => null, 'ltr' => false])

@php
    $raw = $value === null ? '' : (string) $value;
    $persian = strtr($raw, [
        '0' => '۰', '1' => '۱', '2' => '۲', '3' => '۳', '4' => '۴',
        '5' => '۵', '6' => '۶', '7' => '۷', '8' => '۸', '9' => '۹',
    ]);
@endphp

@if ($ltr)
    <span class="ltr">{{ $raw }}</span>
@else
    {{ $persian }}
@endif
