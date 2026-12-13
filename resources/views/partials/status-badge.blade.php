@php
    $map = [
        'active' => ['label' => 'فعال', 'class' => 'status--ok'],
        'suspended' => ['label' => 'معلق', 'class' => 'status--pending'],
        'terminated' => ['label' => 'پایان همکاری', 'class' => 'status--neutral'],
    ];
    $item = $map[$status] ?? ['label' => $status, 'class' => 'status--neutral'];
@endphp
<span class="status {{ $item['class'] }}">{{ $item['label'] }}</span>
