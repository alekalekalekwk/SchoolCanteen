@props(['key' => 'success', 'variant' => 'success'])

@if (session()->has($key))
    <div x-data x-pop {{ $attributes->merge(['class' => 'flex items-start gap-2 rounded-md px-4 py-3 text-sm font-medium '.($variant === 'danger' ? 'bg-danger-soft text-danger' : 'bg-success-soft text-success')]) }} role="status">
        <svg class="mt-0.5 h-4 w-4 shrink-0" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24" aria-hidden="true">
            @if ($variant === 'danger')
                <path stroke-linecap="round" stroke-linejoin="round" d="M12 8v5m0 3h.01M10.3 3.9 1.8 18a2 2 0 0 0 1.7 3h17a2 2 0 0 0 1.7-3L13.7 3.9a2 2 0 0 0-3.4 0Z" />
            @else
                <path stroke-linecap="round" stroke-linejoin="round" d="M5 13l4 4L19 7" />
            @endif
        </svg>
        <span>{{ session($key) }}</span>
    </div>
@endif
