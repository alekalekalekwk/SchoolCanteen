<div class="space-y-6"
     x-data="{ notice: '', timer: null }"
     @notify.window="notice = $event.detail.message; clearTimeout(timer); timer = setTimeout(() => notice = '', 3000)">
    <x-page-header title="Menu & Stok" description="Tab Stok untuk mengisi jumlah porsi tiap hari. Tab Menu untuk menambah, mengubah, atau menghapus menu." />

    <x-flash key="message" />
    <x-flash key="error" variant="danger" />

    <div x-show="notice" x-cloak x-transition.opacity role="status"
         class="fixed inset-x-4 bottom-4 z-40 mx-auto max-w-sm rounded-md bg-ink px-4 py-3 text-sm text-white shadow-lg sm:inset-x-auto sm:right-6"
         x-text="notice"></div>

    @php
        $tabs = [
            'stok' => ['Stok', $soldOutCount > 0 ? $soldOutCount.' habis' : null],
            'menu' => ['Menu', $items->count()],
        ];
    @endphp

    <div class="scrollbar-none flex gap-1 overflow-x-auto border-b border-line" role="tablist">
        @foreach ($tabs as $key => [$label, $count])
            <button type="button" role="tab" id="tab-{{ $key }}" aria-controls="panel-{{ $key }}" aria-selected="{{ $tab === $key ? 'true' : 'false' }}" wire:click="$set('tab', '{{ $key }}')"
                class="-mb-px flex items-center gap-1.5 whitespace-nowrap border-b-2 px-3 py-2 text-sm font-medium transition-colors {{ $tab === $key ? 'border-accent text-ink' : 'border-transparent text-ink-muted hover:text-ink' }}">
                {{ $label }}
                @if (! is_null($count))
                    <span class="rounded px-1.5 text-xs tabular-nums {{ $key === 'stok' ? 'bg-danger-soft text-danger' : ($tab === $key ? 'bg-accent-soft text-accent-hover' : 'bg-surface-hover text-ink-faint') }}">{{ $count }}</span>
                @endif
            </button>
        @endforeach
    </div>

    @if ($tab === 'stok')
        <section id="panel-stok" role="tabpanel" aria-labelledby="tab-stok" class="max-w-2xl">
            @if ($items->isEmpty())
                <div class="py-10 text-center">
                    <p class="text-sm text-ink-muted">Belum ada menu, jadi belum ada stok yang bisa diisi.</p>
                    <x-button variant="secondary" class="mt-3" wire:click="$set('tab', 'menu')">Tambah menu dulu</x-button>
                </div>
            @else
                <p class="mb-2 text-sm text-ink-faint">
                    Ketik jumlah porsi yang tersedia, lalu tekan Enter atau Simpan.
                    @if ($lowStockCount > 0)
                        <span class="text-warning">{{ $lowStockCount }} menu hampir habis.</span>
                    @endif
                </p>

                <ul class="divide-y divide-line border-y border-line">
                    @foreach ($items as $item)
                        <li wire:key="stock-{{ $item->id }}" x-data x-saved data-value="{{ $item->stock_qty }}" class="py-3">
                            <div class="flex items-center gap-3">
                                <div class="min-w-0 flex-1">
                                    <p class="truncate font-medium text-ink">{{ $item->name }}</p>
                                    @if ($item->stock_qty <= 0)
                                        <p class="text-xs font-medium text-danger">Habis, tidak tampil untuk dipesan</p>
                                    @elseif ($item->stock_qty <= 5)
                                        <p class="text-xs font-medium text-warning">Hampir habis</p>
                                    @else
                                        <p class="text-xs text-ink-faint">Tersedia</p>
                                    @endif
                                </div>

                                <label for="stock-{{ $item->id }}" class="sr-only">Stok {{ $item->name }}</label>
                                <input id="stock-{{ $item->id }}" type="number" inputmode="numeric" min="0" wire:model="stock.{{ $item->id }}"
                                    wire:keydown.enter="saveStock({{ $item->id }})" class="field w-20 text-center tabular-nums">
                                <x-button variant="secondary" wire:click="saveStock({{ $item->id }})">Simpan</x-button>
                            </div>

                            @error("stock.{$item->id}")
                                <p class="field-error text-right">{{ $message }}</p>
                            @enderror
                        </li>
                    @endforeach
                </ul>
            @endif
        </section>
    @else
        <div id="panel-menu" role="tabpanel" aria-labelledby="tab-menu" class="grid grid-cols-1 items-start gap-8 lg:grid-cols-[1fr_18rem]">
            <section aria-label="Daftar menu" class="min-w-0">
                @if ($items->isEmpty())
                    <p class="border-y border-line py-6 text-sm text-ink-muted">Belum ada menu. Tambahkan menu pertama lewat formulir di samping.</p>
                @else
                    <ul class="divide-y divide-line border-y border-line">
                        @foreach ($items as $item)
                            <li wire:key="menu-{{ $item->id }}" class="py-3 {{ $editingDetailsId === $item->id ? '-mx-3 rounded-md bg-accent-soft px-3' : '' }}">
                                <div class="flex items-center gap-3">
                                    @if ($item->photo)
                                        <img src="{{ Storage::url($item->photo) }}" alt="" class="h-12 w-12 shrink-0 rounded-md object-cover">
                                    @else
                                        <span class="flex h-12 w-12 shrink-0 items-center justify-center rounded-md bg-surface-subtle text-ink-faint" aria-hidden="true">
                                            <svg class="h-5 w-5" fill="none" stroke="currentColor" stroke-width="1.5" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M4 11h16a8 8 0 0 1-16 0Zm4-4c0-1 1-1.5 1-3m3 3c0-1 1-1.5 1-3m3 3c0-1 1-1.5 1-3" /></svg>
                                        </span>
                                    @endif

                                    <div class="min-w-0 flex-1">
                                        <p class="truncate font-medium text-ink">{{ $item->name }}</p>
                                        <p class="text-sm text-ink-muted tabular-nums">Rp {{ number_format($item->price, 0, ',', '.') }}</p>
                                    </div>

                                    @unless ($editingDetailsId === $item->id)
                                        <div class="flex shrink-0 gap-1">
                                            <x-button variant="ghost" size="sm" wire:click="editDetails({{ $item->id }})">Ubah</x-button>
                                            <x-button variant="danger-ghost" size="sm" wire:click="deleteMenuItem({{ $item->id }})"
                                                wire:confirm="Hapus menu {{ $item->name }}?">Hapus</x-button>
                                        </div>
                                    @endunless
                                </div>

                                @if ($editingDetailsId === $item->id)
                                    <form wire:submit="updateDetails" class="mt-3 space-y-3">
                                        <div class="grid grid-cols-1 gap-3 sm:grid-cols-[1fr_9rem]">
                                            <div>
                                                <label for="edit-name-{{ $item->id }}" class="field-label">Nama menu</label>
                                                <input id="edit-name-{{ $item->id }}" type="text" wire:model="editName" class="field">
                                                @error('editName') <span class="field-error">{{ $message }}</span> @enderror
                                            </div>
                                            <div>
                                                <label for="edit-price-{{ $item->id }}" class="field-label">Harga (Rp)</label>
                                                <input id="edit-price-{{ $item->id }}" type="number" inputmode="numeric" min="0" wire:model="editPrice" class="field tabular-nums">
                                                @error('editPrice') <span class="field-error">{{ $message }}</span> @enderror
                                            </div>
                                        </div>
                                        <div>
                                            <label for="edit-photo-{{ $item->id }}" class="field-label">{{ $item->photo ? 'Ganti foto' : 'Foto' }} <span class="font-normal text-ink-faint">(opsional, maks. 2 MB)</span></label>
                                            <input id="edit-photo-{{ $item->id }}" type="file" accept="image/*" wire:model="editPhoto"
                                                class="w-full text-sm text-ink-muted file:mr-3 file:rounded-md file:border file:border-line-strong file:bg-surface file:px-3 file:py-1.5 file:text-sm file:font-medium file:text-ink hover:file:bg-surface-hover">
                                            @error('editPhoto') <span class="field-error">{{ $message }}</span> @enderror
                                        </div>
                                        <div class="flex gap-2">
                                            <x-button type="submit" wire:loading.attr="disabled" wire:target="editPhoto,updateDetails">Simpan</x-button>
                                            <x-button variant="secondary" wire:click="cancelDetails">Batal</x-button>
                                        </div>
                                    </form>
                                @endif
                            </li>
                        @endforeach
                    </ul>
                @endif
            </section>

            <x-card variant="subtle">
                <h2 class="mb-4 font-semibold text-ink">Tambah menu</h2>
                <form wire:submit="addMenuItem" class="space-y-4">
                    <div>
                        <label for="new-name" class="field-label">Nama menu</label>
                        <input id="new-name" type="text" wire:model="newName" placeholder="Ayam geprek" class="field">
                        @error('newName') <span class="field-error">{{ $message }}</span> @enderror
                    </div>

                    <div class="grid grid-cols-2 gap-3">
                        <div>
                            <label for="new-price" class="field-label">Harga (Rp)</label>
                            <input id="new-price" type="number" inputmode="numeric" wire:model="newPrice" min="0" placeholder="15000" class="field tabular-nums">
                            @error('newPrice') <span class="field-error">{{ $message }}</span> @enderror
                        </div>
                        <div>
                            <label for="new-stock" class="field-label">Stok awal</label>
                            <input id="new-stock" type="number" inputmode="numeric" wire:model="newStock" min="0" placeholder="20" class="field tabular-nums">
                            @error('newStock') <span class="field-error">{{ $message }}</span> @enderror
                        </div>
                    </div>

                    <div>
                        <label for="new-photo" class="field-label">Foto <span class="font-normal text-ink-faint">(opsional)</span></label>
                        <input id="new-photo" type="file" accept="image/*" wire:model="newPhoto"
                            class="w-full text-sm text-ink-muted file:mr-3 file:rounded-md file:border file:border-line-strong file:bg-surface file:px-3 file:py-1.5 file:text-sm file:font-medium file:text-ink hover:file:bg-surface-hover">
                        @error('newPhoto') <span class="field-error">{{ $message }}</span> @enderror
                    </div>

                    <x-button type="submit" class="w-full" wire:loading.attr="disabled" wire:target="newPhoto,addMenuItem">Tambah menu</x-button>
                </form>
            </x-card>
        </div>
    @endif
</div>
