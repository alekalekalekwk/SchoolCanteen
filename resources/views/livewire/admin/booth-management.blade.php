<div class="space-y-6">
    <x-page-header title="Kelola Booth"
        description="Daftar booth kantin beserta pemiliknya. Akun penjual baru bisa dibuat di sini." />

    <x-flash />
    <x-flash key="error" variant="danger" />

    <div class="grid grid-cols-1 items-start gap-8 lg:grid-cols-[1fr_18rem]">
        {{-- Daftar booth --}}
        <section aria-labelledby="booth-list-title" class="min-w-0">
            <h2 id="booth-list-title" class="mb-2 text-sm font-medium text-ink-faint">{{ $booths->count() }} booth</h2>

            @if ($booths->isEmpty())
                <x-card variant="subtle" class="py-10 text-center">
                    <p class="text-sm text-ink-muted">Belum ada booth yang terdaftar.</p>
                </x-card>
            @else
                <ul class="divide-y divide-line border-y border-line">
                    @foreach ($booths as $booth)
                        <li wire:key="booth-{{ $booth->id }}"
                            class="flex items-center gap-4 py-3 {{ $editingBoothId === $booth->id ? '-mx-3 rounded-md bg-accent-soft px-3' : '' }}">
                            <span class="flex h-10 w-10 shrink-0 items-center justify-center rounded-lg font-heading text-lg font-bold {{ $booth->tray['bg'] }} {{ $booth->tray['text'] }}" aria-hidden="true">{{ strtoupper(substr($booth->name, 0, 1)) }}</span>
                            <div class="min-w-0 flex-1">
                                <p class="font-medium text-ink">{{ $booth->name }}</p>
                                <p class="truncate text-sm text-ink-faint">{{ $booth->description ?: 'Tanpa deskripsi' }}</p>
                                <p class="truncate text-xs text-ink-faint xl:hidden">Pemilik: {{ $booth->owner->name ?? 'belum ada' }}</p>
                            </div>
                            <div class="hidden min-w-0 text-right xl:block">
                                @if ($booth->owner)
                                    <p class="text-sm text-ink">{{ $booth->owner->name }}</p>
                                    <p class="truncate text-xs text-ink-faint">{{ $booth->owner->email }}</p>
                                @else
                                    <p class="text-sm text-ink-faint">Belum ada pemilik</p>
                                @endif
                            </div>
                            <div class="flex shrink-0 gap-1">
                                <x-button variant="ghost" size="sm" wire:click="editBooth({{ $booth->id }})">Ubah</x-button>
                                <x-button variant="danger-ghost" size="sm" wire:click="deleteBooth({{ $booth->id }})"
                                    wire:confirm="Hapus booth {{ $booth->name }} beserta semua menunya?">Hapus</x-button>
                            </div>
                        </li>
                    @endforeach
                </ul>
            @endif
        </section>

        {{-- Form samping --}}
        <div class="space-y-6">
            <x-card>
                <h2 class="mb-4 font-semibold text-ink">{{ $editingBoothId ? 'Ubah booth' : 'Booth baru' }}</h2>

                <form wire:submit="{{ $editingBoothId ? 'updateBooth' : 'createBooth' }}" class="space-y-4">
                    <div>
                        <label for="booth-name" class="field-label">Nama booth</label>
                        <input id="booth-name" type="text" wire:model="name" class="field">
                        @error('name') <span class="field-error">{{ $message }}</span> @enderror
                    </div>

                    <div>
                        <label for="booth-description" class="field-label">Deskripsi</label>
                        <textarea id="booth-description" wire:model="description" rows="2" class="field"></textarea>
                    </div>

                    <div>
                        <label for="booth-owner" class="field-label">Pemilik</label>
                        <select id="booth-owner" wire:model="owner_id" class="field">
                            <option value="">Pilih penjual</option>
                            @foreach ($sellers as $seller)
                                <option value="{{ $seller->id }}">{{ $seller->name }}</option>
                            @endforeach
                        </select>
                        @error('owner_id') <span class="field-error">{{ $message }}</span> @enderror
                    </div>

                    <div class="flex gap-2">
                        <x-button type="submit" class="flex-1">{{ $editingBoothId ? 'Simpan' : 'Tambah booth' }}</x-button>
                        @if ($editingBoothId)
                            <x-button variant="secondary" wire:click="cancelEdit">Batal</x-button>
                        @endif
                    </div>
                </form>
            </x-card>

            @unless ($editingBoothId)
                <x-card variant="subtle">
                    <h2 class="font-semibold text-ink">Akun penjual baru</h2>
                    <p class="mt-0.5 text-xs text-ink-faint">Password awal: <code class="rounded bg-surface-hover px-1">password</code></p>

                    <form wire:submit="createSeller" class="mt-4 space-y-3">
                        <div>
                            <label for="seller-name" class="field-label">Nama</label>
                            <input id="seller-name" type="text" wire:model="seller_name" class="field">
                            @error('seller_name') <span class="field-error">{{ $message }}</span> @enderror
                        </div>
                        <div>
                            <label for="seller-email" class="field-label">Email</label>
                            <input id="seller-email" type="email" wire:model="seller_email" class="field">
                            @error('seller_email') <span class="field-error">{{ $message }}</span> @enderror
                        </div>
                        <x-button variant="secondary" type="submit" class="w-full">Buat akun penjual</x-button>
                    </form>
                </x-card>
            @endunless
        </div>
    </div>
</div>
