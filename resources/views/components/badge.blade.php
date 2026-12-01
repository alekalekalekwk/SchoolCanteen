@props(['variant' => 'neutral', 'size' => 'md'])

@php
$variantClasses = match ($variant) {
    'success', 'baik' => 'bg-success-soft text-success',
    'warning', 'waspada' => 'bg-warning-soft text-warning',
    'danger', 'buruk' => 'bg-danger-soft text-danger',
    'info' => 'bg-info-soft text-info',
    default => 'bg-surface-hover text-ink-muted',
};

$sizeClasses = match ($size) {
    'sm' => 'px-1.5 py-0.5 text-[11px]',
    default => 'px-2 py-0.5 text-xs',
};
@endphp

<span {{ $attributes->merge(['class' => "inline-flex items-center whitespace-nowrap rounded font-medium tabular-nums {$variantClasses} {$sizeClasses}"]) }}>
    {{ $slot }}
</span>
