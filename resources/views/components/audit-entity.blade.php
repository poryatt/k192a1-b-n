@props(['type' => null, 'id' => null, 'label' => null])

@php
    $base = $type ? class_basename($type) : null;
    $text = $label ?? $base ?? '—';
@endphp

<span class="audit-entity">
    <span>{{ $text }}</span>
    @if ($id !== null && $id !== '')
        <span class="audit-entity__id ltr" dir="ltr">#{{ $id }}</span>
    @endif
</span>
