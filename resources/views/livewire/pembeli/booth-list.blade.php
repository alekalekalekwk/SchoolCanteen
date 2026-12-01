<div class="space-y-6">
    <x-page-header title="Mau pesan di mana?" description="Pilih booth, pesan menunya, lalu ambil di jam istirahat." />

    <x-flash />

    @if ($booths->isEmpty())
        <x-card variant="subtle" class="py-10 text-center">
            <p class="text-sm text-ink-muted">Belum ada booth yang buka.</p>
        </x-card>
    @else
        <div x-data x-deal class="grid grid-cols-1 gap-4 sm:grid-cols-2 lg:grid-cols-3">
            @foreach ($booths as $booth)
                @php
                    $available = $booth->available_menus_count;
                    $tray = $booth->tray;
                @endphp
                <a href="{{ route('booth.show', $booth->id) }}" wire:navigate wire:key="booth-{{ $booth->id }}" data-deal
                   class="group flex flex-col overflow-hidden rounded-xl border border-line bg-surface transition-[border-color,transform] duration-200 hover:-translate-y-0.5 hover:border-line-strong focus:outline-none focus-visible:ring-2 focus-visible:ring-accent/40">
                    <div class="relative flex h-24 items-end justify-between px-4 pb-3 {{ $tray['bg'] }} {{ $tray['text'] }} {{ $available > 0 ? '' : 'saturate-[.35]' }}">
                        <span class="font-heading text-5xl font-bold leading-none" aria-hidden="true">{{ strtoupper(substr($booth->name, 0, 1)) }}</span>
                        <span class="rounded-full bg-white/90 px-2.5 py-1 text-xs font-semibold {{ $available > 0 ? 'text-success' : 'text-danger' }}">
                            {{ $available > 0 ? $available.' menu tersedia' : 'Semua menu habis' }}
                        </span>
                    </div>
                    <div class="flex items-center gap-3 px-4 py-3">
                        <div class="min-w-0 flex-1">
                            <p class="truncate font-semibold text-ink">{{ $booth->name }}</p>
                            <p class="truncate text-sm text-ink-faint">{{ $booth->description }}</p>
                        </div>
                        <svg class="h-4 w-4 shrink-0 text-ink-faint transition-transform group-hover:translate-x-0.5" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" d="m9 6 6 6-6 6" /></svg>
                    </div>
                </a>
            @endforeach
        </div>
    @endif
</div>
