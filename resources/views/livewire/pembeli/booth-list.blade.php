<div class="space-y-6">
    <x-page-header title="Mau pesan di mana?" description="Pilih booth, pesan menunya, lalu ambil di jam istirahat." />

    <x-flash />

    @if ($booths->isEmpty())
        <x-card variant="subtle" class="py-10 text-center">
            <p class="text-sm text-ink-muted">Belum ada booth yang buka.</p>
        </x-card>
    @else
        <div class="grid grid-cols-1 gap-3 sm:grid-cols-2 lg:grid-cols-3">
            @foreach ($booths as $booth)
                @php $available = $booth->available_menus_count; @endphp
                <a href="{{ route('booth.show', $booth->id) }}" wire:navigate wire:key="booth-{{ $booth->id }}"
                   class="group flex items-center gap-4 rounded-lg border border-line bg-surface p-4 transition-colors hover:border-line-strong hover:bg-surface-subtle focus:outline-none focus-visible:ring-2 focus-visible:ring-accent/30">
                    <div class="flex h-11 w-11 shrink-0 items-center justify-center rounded-md bg-accent-soft text-base font-semibold text-accent-hover" aria-hidden="true">
                        {{ strtoupper(substr($booth->name, 0, 1)) }}
                    </div>
                    <div class="min-w-0 flex-1">
                        <p class="truncate font-semibold text-ink">{{ $booth->name }}</p>
                        <p class="truncate text-sm text-ink-faint">{{ $booth->description }}</p>
                        <p class="mt-1 text-xs font-medium {{ $available > 0 ? 'text-success' : 'text-danger' }}">
                            {{ $available > 0 ? $available.' menu tersedia' : 'Semua menu habis' }}
                        </p>
                    </div>
                    <svg class="h-4 w-4 shrink-0 text-ink-faint transition-transform group-hover:translate-x-0.5" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" d="m9 6 6 6-6 6" /></svg>
                </a>
            @endforeach
        </div>
    @endif
</div>
