@props(['action' => '', 'label' => null, 'raw' => true])

@php
    $text = $label ?? $action;
    $isMapped = $label !== null;
@endphp

<span class="audit-action">
    <span>{{ $text }}</span>
    @if ($raw && $isMapped)
        <code class="ltr" dir="ltr">{{ $action }}</code>
    @endif
</span>
