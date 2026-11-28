<div class="space-y-6">
    {{-- Header + pemilih tanggal --}}
    <div class="flex flex-col md:flex-row md:items-end justify-between gap-4">
        <div>
            <h1 class="text-3xl font-bold font-heading text-black">Catat Jualan Kokurikuler</h1>
            <p class="text-sm text-gray-600 font-sans mt-1">Isi stok awal saat buka, lalu isi sisa stok saat tutup. Omzet dihitung dari barang yang terjual.</p>
        </div>

        <div class="flex items-end gap-2">
            <div>
                <label for="selectedDate" class="block text-xs font-medium text-gray-600 mb-1">Tanggal jualan</label>
                <input id="selectedDate" type="date" wire:model.live="selectedDate" max="{{ now()->toDateString() }}"
                    class="border border-gray-300 rounded-xl px-4 py-2 text-sm font-sans tabular-nums focus:outline-none focus:border-[#F4782A]">
            </div>
            @unless ($isToday)
                <x-button variant="secondary" wire:click="setToday">Hari ini</x-button>
            @endunless
        </div>
    </div>

    @if (session()->has('status'))
        <div class="p-4 bg-[#E3EFE7] text-[#3B7A57] rounded-xl font-medium flex items-center gap-2">
            <svg class="w-5 h-5 flex-shrink-0" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24">
                <path stroke-linecap="round" stroke-linejoin="round" d="M5 13l4 4L19 7" />
            </svg>
            <span>{{ session('status') }}</span>
        </div>
    @endif

    @unless ($isToday)
        <div class="p-4 bg-gray-50 border border-gray-200 text-gray-700 rounded-xl text-sm">
            Anda sedang melihat catatan tanggal {{ \Carbon\Carbon::parse($selectedDate)->format('d-m-Y') }}. Catatan hari lalu hanya bisa dilihat, tidak bisa diubah.
        </div>
    @endunless

    {{-- Ringkasan --}}
    <div class="grid grid-cols-1 sm:grid-cols-3 gap-4">
        <x-card variant="orange">
            <p class="text-xs font-medium text-white/85">Omzet</p>
            <p class="text-2xl font-bold font-heading tabular-nums mt-1">Rp {{ number_format($totalRevenue, 0, ',', '.') }}</p>
        </x-card>
        <x-card>
            <p class="text-xs font-medium text-gray-500">Barang terjual</p>
            <p class="text-2xl font-bold font-heading text-black tabular-nums mt-1">{{ $totalSold }}</p>
        </x-card>
        <x-card>
            <p class="text-xs font-medium text-gray-500">Item sudah ditutup</p>
            <p class="text-2xl font-bold font-heading text-black tabular-nums mt-1">{{ $closedItems->count() }} / {{ $items->count() }}</p>
        </x-card>
    </div>

    @if ($items->isNotEmpty() && $closedItems->count() < $items->count())
        <p class="text-xs text-gray-500">Omzet hanya menghitung item yang sudah ditutup (sisa stoknya sudah diisi).</p>
    @endif

    {{-- Form tambah item, hanya untuk hari ini --}}
    @if ($isToday)
        <x-card class="max-w-3xl">
            <h2 class="text-xl font-bold font-heading text-black mb-4">Tambah Barang Jualan</h2>
            <form wire:submit="addItem" class="grid grid-cols-1 md:grid-cols-[2fr_1fr_1fr_auto] gap-4 md:items-start">
                <div>
                    <label for="name" class="block text-sm font-medium text-gray-700 mb-1">Nama barang</label>
                    <input id="name" type="text" wire:model="name" placeholder="Contoh: Risol Mayo"
                        class="w-full border border-gray-300 rounded-xl px-4 py-2 text-sm font-sans focus:outline-none focus:border-[#F4782A]">
                    @error('name') <span class="text-[#A63D2F] text-xs mt-1 block">{{ $message }}</span> @enderror
                </div>
                <div>
                    <label for="price" class="block text-sm font-medium text-gray-700 mb-1">Harga (Rp)</label>
                    <input id="price" type="number" wire:model="price" min="100" placeholder="5000"
                        class="w-full border border-gray-300 rounded-xl px-4 py-2 text-sm font-sans tabular-nums focus:outline-none focus:border-[#F4782A]">
                    @error('price') <span class="text-[#A63D2F] text-xs mt-1 block">{{ $message }}</span> @enderror
                </div>
                <div>
                    <label for="stock_initial" class="block text-sm font-medium text-gray-700 mb-1">Stok awal</label>
                    <input id="stock_initial" type="number" wire:model="stock_initial" min="1" placeholder="30"
                        class="w-full border border-gray-300 rounded-xl px-4 py-2 text-sm font-sans tabular-nums focus:outline-none focus:border-[#F4782A]">
                    @error('stock_initial') <span class="text-[#A63D2F] text-xs mt-1 block">{{ $message }}</span> @enderror
                </div>
                <div class="md:pt-6">
                    <x-button variant="primary" type="submit" class="w-full md:w-auto">Tambah</x-button>
                </div>
            </form>
        </x-card>
    @endif

    {{-- Daftar item --}}
    <div class="border-b border-brand-sage/20"></div>
    <h2 class="text-2xl font-bold font-heading text-black">Daftar Barang</h2>

    @if ($items->isEmpty())
        <x-card class="text-center py-12">
            <p class="text-gray-500 font-heading text-lg">Belum ada barang yang dicatat.</p>
            @if ($isToday)
                <p class="text-xs text-gray-400 mt-1">Tambahkan barang pertama lewat formulir di atas.</p>
            @endif
        </x-card>
    @else
        <div class="space-y-4">
            @foreach ($items as $item)
                <x-card wire:key="item-{{ $item->id }}" class="space-y-3">
                    <div class="flex flex-col md:flex-row md:items-center justify-between gap-4">
                        <div>
                            <div class="flex items-center gap-2 flex-wrap">
                                <h3 class="font-heading font-bold text-lg text-black">{{ $item->name }}</h3>
                                @if ($item->is_closed)
                                    <x-badge variant="success">Ditutup</x-badge>
                                @else
                                    <x-badge variant="warning">Masih jualan</x-badge>
                                @endif
                            </div>
                            <p class="text-sm text-gray-600 font-sans tabular-nums mt-1">
                                Rp {{ number_format($item->price, 0, ',', '.') }} &middot; Stok awal {{ $item->stock_initial }}
                            </p>
                        </div>

                        @if ($item->is_closed)
                            <div class="flex items-center gap-6 flex-wrap">
                                <dl class="flex gap-6 text-sm tabular-nums">
                                    <div>
                                        <dt class="text-xs text-gray-500">Sisa</dt>
                                        <dd class="font-bold text-black">{{ $item->stock_remaining }}</dd>
                                    </div>
                                    <div>
                                        <dt class="text-xs text-gray-500">Terjual</dt>
                                        <dd class="font-bold text-black">{{ $item->items_sold }}</dd>
                                    </div>
                                    <div>
                                        <dt class="text-xs text-gray-500">Omzet</dt>
                                        <dd class="font-bold text-black">Rp {{ number_format($item->revenue, 0, ',', '.') }}</dd>
                                    </div>
                                </dl>
                                @if ($isToday)
                                    <x-button variant="ghost" wire:click="reopenItem({{ $item->id }})">Buka lagi</x-button>
                                @endif
                            </div>
                        @elseif ($isToday)
                            <div class="flex items-end gap-2">
                                <div>
                                    <label for="remaining-{{ $item->id }}" class="block text-xs font-medium text-gray-600 mb-1">Sisa stok</label>
                                    <input id="remaining-{{ $item->id }}" type="number" min="0" max="{{ $item->stock_initial }}"
                                        wire:model="stockRemainingInputs.{{ $item->id }}"
                                        class="w-24 text-center border border-gray-300 rounded-lg py-1.5 font-bold tabular-nums focus:outline-none focus:border-[#F4782A]">
                                </div>
                                <x-button variant="secondary" wire:click="closeItem({{ $item->id }})">Simpan sisa</x-button>
                            </div>
                        @else
                            <p class="text-sm text-gray-500">Sisa stok tidak dicatat.</p>
                        @endif
                    </div>

                    @error("stockRemainingInputs.{$item->id}")
                        <p class="text-right text-xs text-[#A63D2F] font-medium">{{ $message }}</p>
                    @enderror
                </x-card>
            @endforeach
        </div>
    @endif
</div>
