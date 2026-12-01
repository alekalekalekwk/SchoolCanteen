@props(['type' => 'button', 'variant' => 'primary', 'size' => 'md'])

@php
$base = 'inline-flex items-center justify-center gap-1.5 rounded-md font-medium transition-colors cursor-pointer focus:outline-none focus-visible:ring-2 focus-visible:ring-accent/30 disabled:opacity-50 disabled:cursor-not-allowed';

$variantClasses = match ($variant) {
    'secondary' => 'bg-surface text-ink border border-line-strong hover:bg-surface-subtle',
    'danger' => 'bg-surface text-danger border border-danger/30 hover:bg-danger-soft',
    'ghost' => 'bg-transparent text-ink-muted hover:bg-surface-hover hover:text-ink',
    'danger-ghost' => 'bg-transparent text-danger hover:bg-danger-soft',
    default => 'bg-accent text-white hover:bg-accent-hover',
};

$sizeClasses = match ($size) {
    'sm' => 'min-h-8 px-2.5 py-1.5 text-xs',
    'lg' => 'px-5 py-3 text-base',
    default => 'px-3.5 py-2 text-sm',
};
@endphp

<button type="{{ $type }}" {{ $attributes->merge(['class' => "{$base} {$variantClasses} {$sizeClasses}"]) }}>
    {{ $slot }}
</button>
