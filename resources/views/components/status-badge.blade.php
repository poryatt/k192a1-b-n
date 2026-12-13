@props(['status'])

@php
    $map = [
        'active' => ['label' => 'فعال', 'tone' => 'success'],
        'suspended' => ['label' => 'معلق', 'tone' => 'warning'],
        'terminated' => ['label' => 'پایان همکاری', 'tone' => 'neutral'],
    ];
    $item = $map[$status] ?? ['label' => $status, 'tone' => 'neutral'];
@endphp

<span {{ $attributes->merge(['class' => 'status status--'.$item['tone']]) }}>
    <span class="status__dot" aria-hidden="true"></span>
    {{ $item['label'] }}
</span>
