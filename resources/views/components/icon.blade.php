@props([
    'name',
    'size' => 18,
    'strokeWidth' => 1.85,
    'label' => null,
])

@php
    static $svgCache = [];
    $safeName = preg_replace('/[^a-z0-9\-]/', '', strtolower((string) $name));
    if (!isset($svgCache[$safeName])) {
        $path = public_path('assets/icons/lucide/' . $safeName . '.svg');
        $raw = is_file($path) ? @file_get_contents($path) : '';
        $svgCache[$safeName] = $raw ?: '';
    }
    $svg = $svgCache[$safeName];
    $attrString = $attributes->merge([
        'class' => 'sms-lucide-icon',
        'width' => $size,
        'height' => $size,
        'stroke-width' => $strokeWidth,
    ])->toHtml();
    $aria = $label ? 'aria-label="' . e($label) . '" role="img"' : 'aria-hidden="true" focusable="false"';
@endphp

@if($svg)
{!! preg_replace('/^<svg\b[^>]*>/', '<svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-linecap="round" stroke-linejoin="round" ' . $aria . ' ' . $attrString . '>', trim($svg), 1) !!}
@endif
