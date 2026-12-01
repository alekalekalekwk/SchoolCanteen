@props(['variant' => 'default', 'padding' => true])

@php
$classes = match ($variant) {
    'subtle' => 'bg-surface-subtle border border-line rounded-lg',
    default => 'bg-surface border border-line rounded-lg',
};
@endphp

<div {{ $attributes->merge(['class' => $classes.($padding ? ' p-5' : '')]) }}>
    {{ $slot }}
</div>
