<div class="pb-24 lg:pb-0">
    <a href="{{ route('dashboard') }}" wire:navigate class="inline-flex items-center gap-1 text-sm text-ink-muted hover:text-ink">
        <svg class="h-4 w-4" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" d="m15 6-6 6 6 6" /></svg>
        Semua booth
    </a>

    <div class="mt-3 flex items-center gap-4">
        <span class="flex h-14 w-14 shrink-0 items-center justify-center rounded-xl font-heading text-3xl font-bold {{ $booth->tray['bg'] }} {{ $booth->tray['text'] }}" aria-hidden="true">{{ strtoupper(substr($booth->name, 0, 1)) }}</span>
        <x-page-header class="min-w-0 flex-1" :title="$booth->name" :description="$booth->description" />
    </div>

    @php $orderingClosed = empty($timeSlots); @endphp

    <div class="mt-6 space-y-3">
        @if ($orderingClosed)
            <div class="rounded-lg border border-sun/50 bg-sun-soft px-4 py-3 text-sm text-sun-ink" role="status">
                <p class="font-semibold">Pemesanan hari ini sudah ditutup</p>
                <p class="mt-0.5">Semua jam ambil hari ini sudah lewat. Menu tetap bisa dilihat, dan pemesanan dibuka lagi besok pagi.</p>
            </div>
        @endif
        @error('order')
            <p class="rounded-md bg-danger-soft px-4 py-3 text-sm font-medium text-danger" role="alert">{{ $message }}</p>
        @enderror
        @error('quantities')
            <p class="rounded-md bg-danger-soft px-4 py-3 text-sm font-medium text-danger" role="alert">{{ $message }}</p>
        @enderror
    </div>

    <form wire:submit="placeOrder" class="mt-4 grid grid-cols-1 items-start gap-8 {{ $orderingClosed ? '' : 'lg:grid-cols-[1fr_22rem]' }}">
        {{-- Menu --}}
        <section aria-labelledby="menu-title">
            <h2 id="menu-title" class="mb-2 font-semibold text-ink">Menu</h2>

            @if ($booth->menuItems->isEmpty())
                <p class="border-y border-line py-6 text-sm text-ink-muted">Booth ini belum punya menu.</p>
            @else
                <ul class="divide-y divide-line border-y border-line">
                    @foreach ($booth->menuItems as $item)
                        @php
                            $qty = (int) ($quantities[$item->id] ?? 0);
                            $soldOut = $item->stock_qty <= 0;
                        @endphp
                        <li wire:key="menu-{{ $item->id }}" class="flex items-center gap-4 py-3 {{ $soldOut ? 'opacity-60' : '' }}">
                            @if ($item->photo)
                                <img src="{{ Storage::url($item->photo) }}" alt="" class="h-16 w-16 shrink-0 rounded-md object-cover">
                            @else
                                <div class="flex h-16 w-16 shrink-0 items-center justify-center rounded-md bg-surface-subtle text-ink-faint" aria-hidden="true">
                                    <svg class="h-6 w-6" fill="none" stroke="currentColor" stroke-width="1.5" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M4 11h16a8 8 0 0 1-16 0Zm4-4c0-1 1-1.5 1-3m3 3c0-1 1-1.5 1-3m3 3c0-1 1-1.5 1-3" /></svg>
                                </div>
                            @endif

                            <div class="min-w-0 flex-1">
                                <p class="font-medium text-ink">{{ $item->name }}</p>
                                <p class="text-sm text-ink-muted tabular-nums">Rp {{ number_format($item->price, 0, ',', '.') }}</p>
                                @if ($soldOut)
                                    <p class="text-xs font-medium text-danger">Habis</p>
                                @elseif ($item->stock_qty <= 5)
                                    <p class="text-xs font-medium text-warning">Sisa {{ $item->stock_qty }}</p>
                                @endif
                            </div>

                            @unless ($soldOut || $orderingClosed)
                                <div class="flex shrink-0 items-center rounded-md border {{ $qty > 0 ? 'border-accent/40 bg-accent-soft' : 'border-line-strong' }}" role="group" aria-label="Jumlah {{ $item->name }}">
                                    <button type="button" wire:click="$set('quantities.{{ $item->id }}', {{ max(0, $qty - 1) }})" @disabled($qty <= 0)
                                        class="flex h-9 w-9 items-center justify-center text-ink-muted hover:bg-surface-hover disabled:opacity-40" aria-label="Kurangi">
                                        <svg class="h-4 w-4" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24" aria-hidden="true"><path stroke-linecap="round" d="M5 12h14" /></svg>
                                    </button>
                                    <span x-data x-bump data-value="{{ $qty }}" class="inline-block w-8 text-center text-sm font-semibold tabular-nums {{ $qty > 0 ? 'text-accent' : 'text-ink-faint' }}" aria-live="polite">{{ $qty }}</span>
                                    <button type="button" wire:click="$set('quantities.{{ $item->id }}', {{ min($item->stock_qty, $qty + 1) }})" @disabled($qty >= $item->stock_qty)
                                        class="flex h-9 w-9 items-center justify-center text-ink-muted hover:bg-surface-hover disabled:opacity-40" aria-label="Tambah">
                                        <svg class="h-4 w-4" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24" aria-hidden="true"><path stroke-linecap="round" d="M12 5v14M5 12h14" /></svg>
                                    </button>
                                </div>
                            @endunless
                        </li>
                    @endforeach
                </ul>
            @endif
        </section>

        {{-- Ringkasan & jam ambil --}}
        <aside id="ringkasan" aria-labelledby="summary-title" class="lg:sticky lg:top-20 {{ $orderingClosed ? 'hidden' : '' }}">
            <x-card class="border-t-4 {{ $booth->tray['soft'] }}">
                @if (empty($timeSlots))
                    <p class="font-semibold text-ink">Pemesanan sudah ditutup</p>
                    <p class="mt-1 text-sm text-ink-muted">Semua jam ambil hari ini sudah lewat. Coba lagi besok.</p>
                @else
                    <h2 id="summary-title" class="font-semibold text-ink">Jam ambil</h2>
                    <div class="mt-3 grid grid-cols-2 gap-2">
                        @foreach ($timeSlots as $value => $label)
                            <button type="button" wire:click="$set('pickup_time', '{{ $value }}')" aria-pressed="{{ $pickup_time === $value ? 'true' : 'false' }}"
                                class="rounded-md border px-3 py-2 text-sm font-medium tabular-nums transition-colors {{ $pickup_time === $value ? 'border-accent bg-accent text-white' : 'border-line-strong text-ink-muted hover:border-accent/40 hover:bg-accent-soft' }}">
                                {{ $label }}
                            </button>
                        @endforeach
                    </div>
                    @error('pickup_time') <span class="field-error">{{ $message }}</span> @enderror

                    <h3 class="mt-6 font-semibold text-ink">Pesanan</h3>
                    @php $chosen = collect($quantities)->filter(fn ($qty) => $qty > 0); @endphp
                    @if ($chosen->isEmpty())
                        <p class="mt-2 text-sm text-ink-faint">Belum ada menu yang dipilih.</p>
                    @else
                        <ul class="mt-2 space-y-1.5 text-sm">
                            @foreach ($chosen as $id => $qty)
                                @php $chosenItem = $booth->menuItems->find($id); @endphp
                                @if ($chosenItem)
                                    <li class="flex justify-between gap-3">
                                        <span class="text-ink-muted">{{ $qty }}x {{ $chosenItem->name }}</span>
                                        <span class="text-ink tabular-nums">Rp {{ number_format($chosenItem->price * $qty, 0, ',', '.') }}</span>
                                    </li>
                                @endif
                            @endforeach
                        </ul>
                    @endif

                    <div class="mt-4 flex items-center justify-between border-t border-line pt-4">
                        <span class="text-sm text-ink-muted">Total</span>
                        <span x-data x-count data-prefix="Rp " data-value="{{ $this->totalPrice }}" class="figure text-2xl font-bold text-ink">Rp {{ number_format($this->totalPrice, 0, ',', '.') }}</span>
                    </div>
                    <p class="mt-1 text-xs text-ink-faint">Bayar di booth saat mengambil pesanan.</p>

                    <x-button type="submit" size="lg" class="mt-4 w-full" wire:loading.attr="disabled" wire:target="placeOrder">
                        <span wire:loading.remove wire:target="placeOrder">Pesan sekarang</span>
                        <span wire:loading wire:target="placeOrder">Memproses...</span>
                    </x-button>
                @endif
            </x-card>
        </aside>
    </form>

    {{-- Bar total di HP supaya tidak perlu gulir untuk melihat total --}}
    @if (! empty($timeSlots) && $this->totalPrice > 0)
        <div class="fixed inset-x-0 bottom-0 z-20 border-t border-line bg-surface px-4 py-3 lg:hidden">
            <div class="mx-auto flex max-w-6xl items-center justify-between gap-4">
                <div>
                    <p class="text-xs text-ink-faint">Total</p>
                    <p x-data x-count data-prefix="Rp " data-value="{{ $this->totalPrice }}" class="figure text-lg font-bold text-ink">Rp {{ number_format($this->totalPrice, 0, ',', '.') }}</p>
                </div>
                <a href="#ringkasan" class="inline-flex items-center rounded-md bg-accent px-4 py-2.5 text-sm font-medium text-white hover:bg-accent-hover">
                    Pilih jam ambil
                </a>
            </div>
        </div>
    @endif
</div>
