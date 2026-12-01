<div class="space-y-8">
    <x-page-header title="Jadwal Ambil"
        description="Slot jam ambil pesanan. Senin dan hari biasa berjalan otomatis; jadwal darurat menggantikan keduanya saat diaktifkan." />

    {{-- Status jadwal darurat --}}
    <div class="flex flex-col gap-3 rounded-lg border px-5 py-4 sm:flex-row sm:items-center sm:justify-between {{ $setting->override_active ? 'border-danger/30 bg-danger-soft' : 'border-line bg-surface-subtle' }}">
        <div>
            @if ($setting->override_active)
                <p class="font-semibold text-danger">Jadwal darurat sedang aktif</p>
                <p class="text-sm text-danger">Siswa hanya bisa memilih slot di jadwal darurat. Jadwal Senin dan hari biasa diabaikan.</p>
            @else
                <p class="font-semibold text-ink">Jadwal normal</p>
                <p class="text-sm text-ink-muted">Hari ini memakai jadwal {{ now()->isMonday() ? 'Senin' : 'hari biasa' }}.</p>
            @endif
        </div>
        <x-button variant="{{ $setting->override_active ? 'secondary' : 'danger' }}" wire:click="toggleOverride"
            wire:confirm="{{ $setting->override_active ? 'Kembalikan ke jadwal normal?' : 'Aktifkan jadwal darurat? Semua siswa akan langsung memakai slot darurat.' }}">
            {{ $setting->override_active ? 'Kembali ke jadwal normal' : 'Aktifkan jadwal darurat' }}
        </x-button>
    </div>

    <div class="grid grid-cols-1 gap-8 md:grid-cols-3">
        @foreach (['senin' => ['Senin', 'Berlaku setiap Senin'], 'reguler' => ['Hari biasa', 'Selasa sampai Jumat'], 'override' => ['Darurat', 'Dipakai saat diaktifkan']] as $slotType => [$label, $hint])
            <section wire:key="slots-{{ $slotType }}" aria-labelledby="slots-{{ $slotType }}-title">
                <div class="mb-2">
                    <h2 id="slots-{{ $slotType }}-title" class="font-semibold text-ink">{{ $label }}</h2>
                    <p class="text-xs text-ink-faint">{{ $hint }}</p>
                </div>

                <ul class="divide-y divide-line border-y border-line">
                    @forelse ($$slotType as $slot)
                        <li wire:key="slot-{{ $slot->id }}" class="flex items-center justify-between gap-2 py-2.5 {{ $editingId === $slot->id ? '-mx-2 rounded-md bg-accent-soft px-2' : '' }}">
                            <span class="whitespace-nowrap font-medium text-ink tabular-nums">{{ $slot->label }}</span>
                            <div class="flex shrink-0">
                                <x-button variant="ghost" size="sm" wire:click="edit({{ $slot->id }})">Ubah</x-button>
                                <x-button variant="ghost" size="sm" class="hover:text-danger" wire:click="delete({{ $slot->id }})"
                                    wire:confirm="Hapus slot {{ $slot->label }}?">Hapus</x-button>
                            </div>
                        </li>
                    @empty
                        <li class="py-3 text-sm text-ink-faint">Belum ada slot.</li>
                    @endforelse
                </ul>

                <button type="button" wire:click="$set('type', '{{ $slotType }}')"
                    class="mt-2 inline-flex items-center gap-1 rounded-md px-2 py-1 text-sm text-ink-muted hover:bg-surface-hover hover:text-ink">
                    <svg class="h-4 w-4" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24" aria-hidden="true"><path stroke-linecap="round" d="M12 5v14M5 12h14" /></svg>
                    Tambah slot
                </button>
            </section>
        @endforeach
    </div>

    @if ($type)
        @php $typeLabel = ['senin' => 'Senin', 'reguler' => 'hari biasa', 'override' => 'darurat'][$type] ?? $type; @endphp
        <x-card class="max-w-xl">
            <h3 class="mb-4 font-semibold text-ink">{{ $editingId ? 'Ubah slot' : 'Slot baru' }} untuk jadwal {{ $typeLabel }}</h3>
            <form wire:submit="save" class="space-y-4">
                <div class="grid grid-cols-3 gap-3">
                    <div>
                        <label for="slot-start" class="field-label">Mulai</label>
                        <input id="slot-start" type="time" wire:model="start_time" class="field tabular-nums">
                    </div>
                    <div>
                        <label for="slot-end" class="field-label">Selesai</label>
                        <input id="slot-end" type="time" wire:model="end_time" class="field tabular-nums">
                    </div>
                    <div>
                        <label for="slot-order" class="field-label">Urutan</label>
                        <input id="slot-order" type="number" wire:model="sort_order" class="field tabular-nums">
                    </div>
                </div>
                @error('start_time') <span class="field-error">{{ $message }}</span> @enderror
                @error('end_time') <span class="field-error">{{ $message }}</span> @enderror
                @error('sort_order') <span class="field-error">{{ $message }}</span> @enderror

                <div class="flex gap-2">
                    <x-button type="submit">Simpan</x-button>
                    <x-button variant="secondary" wire:click="cancelEdit">Batal</x-button>
                </div>
            </form>
        </x-card>
    @endif
</div>
