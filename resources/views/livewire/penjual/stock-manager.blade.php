<div class="space-y-8"
     x-data="{ notice: '', timer: null }"
     @notify.window="notice = $event.detail.message; clearTimeout(timer); timer = setTimeout(() => notice = '', 3000)">
    <x-page-header title="Kelola Stok" description="Ubah jumlah stok dan foto menu booth Anda. Menu dengan stok 0 tampil sebagai Habis untuk siswa." />

    <x-flash key="message" />
    <x-flash key="error" variant="danger" />

    {{-- Notifikasi singkat setelah stok atau foto disimpan --}}
    <div x-show="notice" x-cloak x-transition.opacity role="status"
         class="fixed inset-x-4 bottom-4 z-40 mx-auto max-w-sm rounded-md bg-ink px-4 py-3 text-sm text-white shadow-lg sm:inset-x-auto sm:right-6"
         x-text="notice"></div>

    <section aria-labelledby="menu-list-title" class="space-y-3">
        <h2 id="menu-list-title" class="font-semibold text-ink">Menu <span class="font-normal text-ink-faint tabular-nums">{{ $items->count() }}</span></h2>

        @if ($items->isEmpty())
            <p class="border-y border-line py-6 text-sm text-ink-muted">Belum ada menu. Tambahkan menu pertama lewat formulir di bawah.</p>
        @else
            <ul class="divide-y divide-line border-y border-line">
                @foreach ($items as $item)
                    <li wire:key="item-{{ $item->id }}" x-data x-saved data-value="{{ $item->stock_qty }}" class="-mx-3 rounded-md px-3 py-3">
                        <div class="flex flex-col gap-3 sm:flex-row sm:items-center">
                            <div class="flex min-w-0 flex-1 items-center gap-3">
                                <button type="button" wire:click="$set('editingItem', {{ $item->id }})"
                                    class="group relative h-12 w-12 shrink-0 overflow-hidden rounded-md focus:outline-none focus-visible:ring-2 focus-visible:ring-accent/30"
                                    aria-label="{{ $item->photo ? 'Ganti foto' : 'Tambah foto' }} {{ $item->name }}">
                                    @if ($item->photo)
                                        <img src="{{ Storage::url($item->photo) }}" alt="" class="h-full w-full object-cover">
                                    @else
                                        <span class="flex h-full w-full items-center justify-center border border-dashed border-line-strong text-ink-faint group-hover:bg-surface-subtle">
                                            <svg class="h-5 w-5" fill="none" stroke="currentColor" stroke-width="1.5" viewBox="0 0 24 24" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" d="M4 8h3l2-3h6l2 3h3v11H4V8Zm8 8a3 3 0 1 0 0-6 3 3 0 0 0 0 6Z" /></svg>
                                        </span>
                                    @endif
                                </button>

                                <div class="min-w-0">
                                    <p class="truncate font-medium text-ink">{{ $item->name }}</p>
                                    <p class="text-sm text-ink-muted tabular-nums">
                                        Rp {{ number_format($item->price, 0, ',', '.') }}
                                        @if ($item->stock_qty <= 0)
                                            <span class="ml-1 font-medium text-danger">· Habis</span>
                                        @elseif ($item->stock_qty <= 5)
                                            <span class="ml-1 font-medium text-warning">· Sisa {{ $item->stock_qty }}</span>
                                        @endif
                                    </p>
                                </div>
                            </div>

                            <div class="flex items-center gap-2">
                                <label for="stock-{{ $item->id }}" class="text-sm text-ink-faint">Stok</label>
                                <input id="stock-{{ $item->id }}" type="number" inputmode="numeric" min="0" wire:model="stock.{{ $item->id }}"
                                    wire:keydown.enter="saveStock({{ $item->id }})" class="field w-20 text-center tabular-nums">
                                <x-button variant="secondary" wire:click="saveStock({{ $item->id }})">Simpan</x-button>
                                <x-button variant="ghost" size="sm" wire:click="editDetails({{ $item->id }})">Ubah</x-button>
                                <x-button variant="ghost" size="sm" class="hover:text-danger" wire:click="deleteMenuItem({{ $item->id }})"
                                    wire:confirm="Hapus menu {{ $item->name }}?">Hapus</x-button>
                            </div>
                        </div>

                        @error("stock.{$item->id}")
                            <p class="field-error sm:text-right">{{ $message }}</p>
                        @enderror

                        @if ($editingDetailsId === $item->id)
                            <form wire:submit="updateDetails" class="mt-3 flex flex-col gap-3 rounded-md bg-surface-subtle p-3 sm:flex-row sm:items-end">
                                <div class="flex-1">
                                    <label for="edit-name-{{ $item->id }}" class="field-label">Nama menu</label>
                                    <input id="edit-name-{{ $item->id }}" type="text" wire:model="editName" class="field">
                                    @error('editName') <span class="field-error">{{ $message }}</span> @enderror
                                </div>
                                <div class="sm:w-36">
                                    <label for="edit-price-{{ $item->id }}" class="field-label">Harga (Rp)</label>
                                    <input id="edit-price-{{ $item->id }}" type="number" inputmode="numeric" min="0" wire:model="editPrice" class="field tabular-nums">
                                    @error('editPrice') <span class="field-error">{{ $message }}</span> @enderror
                                </div>
                                <div class="flex gap-2">
                                    <x-button type="submit">Simpan</x-button>
                                    <x-button variant="secondary" wire:click="cancelDetails">Batal</x-button>
                                </div>
                            </form>
                        @endif

                        @if ($editingItem === $item->id)
                            <div class="mt-3 flex flex-col gap-3 rounded-md bg-surface-subtle p-3 sm:flex-row sm:items-end sm:justify-between">
                                <div>
                                    <label for="photo-{{ $item->id }}" class="field-label">{{ $item->photo ? 'Foto baru' : 'Foto menu' }}</label>
                                    <input id="photo-{{ $item->id }}" type="file" accept="image/*" wire:model="newPhotos.{{ $item->id }}"
                                        class="text-sm text-ink-muted file:mr-3 file:rounded-md file:border file:border-line-strong file:bg-surface file:px-3 file:py-1.5 file:text-sm file:font-medium file:text-ink hover:file:bg-surface-hover">
                                    <p class="mt-1 text-xs text-ink-faint">Gambar, maksimal 2 MB.</p>
                                    @error("newPhotos.{$item->id}") <span class="field-error">{{ $message }}</span> @enderror
                                </div>
                                <div class="flex gap-2">
                                    <x-button wire:click="replacePhoto({{ $item->id }})" wire:loading.attr="disabled" wire:target="newPhotos.{{ $item->id }},replacePhoto">Simpan foto</x-button>
                                    <x-button variant="secondary" wire:click="$set('editingItem', null)">Batal</x-button>
                                </div>
                            </div>
                        @endif
                    </li>
                @endforeach
            </ul>
        @endif
    </section>

    <section aria-labelledby="add-menu-title">
        <x-card variant="subtle" class="max-w-2xl">
            <h2 id="add-menu-title" class="mb-4 font-semibold text-ink">Tambah menu</h2>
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
                        class="text-sm text-ink-muted file:mr-3 file:rounded-md file:border file:border-line-strong file:bg-surface file:px-3 file:py-1.5 file:text-sm file:font-medium file:text-ink hover:file:bg-surface-hover">
                    @error('newPhoto') <span class="field-error">{{ $message }}</span> @enderror
                </div>

                <x-button type="submit" wire:loading.attr="disabled" wire:target="newPhoto,addMenuItem">Tambah menu</x-button>
            </form>
        </x-card>
    </section>
</div>
