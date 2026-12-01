<div class="space-y-8">
    <x-page-header title="Catat Jualan"
        description="Isi stok awal saat mulai jualan, lalu isi sisa stok saat tutup. Omzet dihitung dari barang yang terjual.">
        <x-slot:actions>
            <div>
                <label for="selectedDate" class="field-label">Tanggal</label>
                <input id="selectedDate" type="date" wire:model.live="selectedDate" max="{{ now()->toDateString() }}" class="field w-auto tabular-nums">
            </div>
            @unless ($isToday)
                <x-button variant="secondary" wire:click="setToday">Hari ini</x-button>
            @endunless
        </x-slot:actions>
    </x-page-header>

    <x-flash key="status" />

    @unless ($isToday)
        <p class="rounded-md bg-info-soft px-4 py-3 text-sm text-info">
            Catatan tanggal {{ \Carbon\Carbon::parse($selectedDate)->format('d-m-Y') }}. Catatan hari sebelumnya hanya bisa dilihat.
        </p>
    @endunless

    {{-- Ringkasan --}}
    <dl class="grid grid-cols-3 divide-x divide-line border-y border-line">
        <div class="py-4 pr-4">
            <dt class="text-xs text-ink-faint">Omzet</dt>
            <dd x-data x-count data-prefix="Rp " data-value="{{ $totalRevenue }}" class="figure mt-1 break-words text-lg font-bold text-accent sm:text-3xl">Rp {{ number_format($totalRevenue, 0, ',', '.') }}</dd>
        </div>
        <div class="px-4 py-4">
            <dt class="text-xs text-ink-faint">Terjual</dt>
            <dd x-data x-count data-value="{{ $totalSold }}" class="figure mt-1 text-2xl font-bold text-ink sm:text-3xl">{{ $totalSold }}</dd>
        </div>
        <div class="py-4 pl-4">
            <dt class="text-xs text-ink-faint">Sudah ditutup</dt>
            <dd class="mt-1 text-xl font-semibold text-ink tabular-nums sm:text-2xl">{{ $closedItems->count() }}<span class="text-ink-faint">/{{ $items->count() }}</span></dd>
        </div>
    </dl>
    @if ($items->isNotEmpty() && $closedItems->count() < $items->count())
        <p class="-mt-6 text-xs text-ink-faint">Omzet baru menghitung barang yang sisa stoknya sudah diisi.</p>
    @endif

    {{-- Daftar barang --}}
    <section aria-labelledby="items-title" class="space-y-3">
        <h2 id="items-title" class="font-semibold text-ink">Barang</h2>

        @if ($items->isEmpty())
            <p class="border-y border-line py-6 text-sm text-ink-muted">
                Belum ada barang yang dicatat{{ $isToday ? '. Tambahkan lewat formulir di bawah.' : ' pada tanggal ini.' }}
            </p>
        @else
            <ul class="divide-y divide-line border-y border-line">
                @foreach ($items as $item)
                    <li wire:key="item-{{ $item->id }}" class="py-3">
                        <div class="flex flex-col gap-3 sm:flex-row sm:items-center sm:justify-between">
                            <div class="min-w-0">
                                <div class="flex flex-wrap items-center gap-2">
                                    <p class="font-medium text-ink">{{ $item->name }}</p>
                                    @if ($item->is_closed)
                                        <x-badge variant="success">Ditutup</x-badge>
                                    @else
                                        <x-badge variant="warning">Masih jualan</x-badge>
                                    @endif
                                </div>
                                <p class="text-sm text-ink-faint tabular-nums">
                                    Rp {{ number_format($item->price, 0, ',', '.') }} · stok awal {{ $item->stock_initial }}
                                </p>
                            </div>

                            @if ($item->is_closed)
                                <div class="flex items-center gap-5">
                                    <dl class="flex gap-5 text-sm tabular-nums">
                                        <div><dt class="text-xs text-ink-faint">Sisa</dt><dd class="font-medium text-ink">{{ $item->stock_remaining }}</dd></div>
                                        <div><dt class="text-xs text-ink-faint">Terjual</dt><dd class="font-medium text-ink">{{ $item->items_sold }}</dd></div>
                                        <div><dt class="text-xs text-ink-faint">Omzet</dt><dd class="font-medium text-ink">Rp {{ number_format($item->revenue, 0, ',', '.') }}</dd></div>
                                    </dl>
                                    @if ($isToday)
                                        <x-button variant="ghost" size="sm" wire:click="reopenItem({{ $item->id }})">Buka lagi</x-button>
                                    @endif
                                </div>
                            @elseif ($isToday)
                                <div class="flex items-end gap-2">
                                    <div>
                                        <label for="remaining-{{ $item->id }}" class="field-label text-xs">Sisa stok</label>
                                        <input id="remaining-{{ $item->id }}" type="number" inputmode="numeric" min="0" max="{{ $item->stock_initial }}"
                                            wire:model="stockRemainingInputs.{{ $item->id }}" class="field w-24 text-center tabular-nums">
                                    </div>
                                    <x-button variant="secondary" wire:click="closeItem({{ $item->id }})">Simpan sisa</x-button>
                                </div>
                            @else
                                <p class="text-sm text-ink-faint">Sisa stok tidak dicatat</p>
                            @endif
                        </div>

                        @error("stockRemainingInputs.{$item->id}")
                            <p class="field-error sm:text-right">{{ $message }}</p>
                        @enderror
                    </li>
                @endforeach
            </ul>
        @endif
    </section>

    {{-- Form tambah barang, hanya untuk hari ini --}}
    @if ($isToday)
        <section aria-labelledby="add-item-title">
            <x-card variant="subtle">
                <h2 id="add-item-title" class="mb-4 font-semibold text-ink">Tambah barang</h2>
                <form wire:submit="addItem" class="grid grid-cols-2 gap-3 sm:grid-cols-[2fr_1fr_1fr_auto] sm:items-start">
                    <div class="col-span-2 sm:col-span-1">
                        <label for="name" class="field-label">Nama barang</label>
                        <input id="name" type="text" wire:model="name" placeholder="Risol mayo" class="field">
                        @error('name') <span class="field-error">{{ $message }}</span> @enderror
                    </div>
                    <div>
                        <label for="price" class="field-label">Harga (Rp)</label>
                        <input id="price" type="number" inputmode="numeric" wire:model="price" min="100" placeholder="5000" class="field tabular-nums">
                        @error('price') <span class="field-error">{{ $message }}</span> @enderror
                    </div>
                    <div>
                        <label for="stock_initial" class="field-label">Stok awal</label>
                        <input id="stock_initial" type="number" inputmode="numeric" wire:model="stock_initial" min="1" placeholder="30" class="field tabular-nums">
                        @error('stock_initial') <span class="field-error">{{ $message }}</span> @enderror
                    </div>
                    <div class="col-span-2 sm:col-span-1 sm:pt-6">
                        <x-button type="submit" class="w-full sm:w-auto">Tambah</x-button>
                    </div>
                </form>
            </x-card>
        </section>
    @endif
</div>
