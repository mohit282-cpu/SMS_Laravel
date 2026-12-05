@props([
    'name',
    'size' => 18,
    'strokeWidth' => 1.85,
    'label' => null,
])

@php
    $safeName = preg_replace('/[^a-z0-9\-]/', '', strtolower((string) $name));
    $fontSize = is_numeric($size) ? ($size . 'px') : (string) $size;
    $aria = $label ? 'aria-label="' . e($label) . '" role="img"' : 'aria-hidden="true"';
@endphp

@if($safeName !== '')
<i {{ $attributes->merge(['class' => 'lucide icon-' . $safeName . ' sms-lucide-icon', 'style' => 'font-size: ' . $fontSize . '; line-height: 1;']) }} {!! $aria !!}></i>
@endif
