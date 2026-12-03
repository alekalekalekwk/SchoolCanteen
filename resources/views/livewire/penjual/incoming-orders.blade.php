<div wire:poll.15s class="space-y-6">
    <x-page-header title="Order Masuk" description="Tandai pesanan siap saat sudah dibuat, dan tandai lunas saat siswa membayar." />

    <x-flash key="report_success" />

    <div class="flex items-center gap-2">
        <label for="payment-filter" class="text-sm text-ink-faint">Pembayaran</label>
        <select id="payment-filter" wire:model.live="paymentFilter" class="field w-44">
            <option value="semua">Semua</option>
            <option value="belum_bayar">Belum bayar</option>
            <option value="sudah_bayar">Lunas</option>
        </select>
    </div>

    @php
        $pending = $orders->where('status', 'diproses');
        $ready = $orders->where('status', 'siap');
        $done = $orders->where('status', 'selesai');
        $groups = [
            ['Perlu dibuat', $pending, 'Belum ada pesanan baru. Pesanan dari siswa muncul di sini otomatis.'],
            ['Menunggu diambil', $ready, 'Tidak ada pesanan yang menunggu diambil.'],
        ];
    @endphp

    <dl class="grid grid-cols-3 divide-x divide-line border-y border-line">
        <div class="py-3 pr-3">
            <dt class="text-xs text-ink-faint">Perlu dibuat</dt>
            <dd class="figure text-2xl font-bold {{ $pending->count() > 0 ? 'text-warning' : 'text-ink' }}">{{ $pending->count() }}</dd>
        </div>
        <div class="px-3 py-3">
            <dt class="text-xs text-ink-faint">Menunggu diambil</dt>
            <dd class="figure text-2xl font-bold text-ink">{{ $ready->count() }}</dd>
        </div>
        <div class="py-3 pl-3">
            <dt class="text-xs text-ink-faint">Belum bayar</dt>
            <dd class="figure text-2xl font-bold text-ink">{{ $orders->where('payment_status', 'belum_bayar')->count() }}</dd>
        </div>
    </dl>

    @foreach ($groups as [$groupTitle, $groupOrders, $emptyText])
        <section class="space-y-3" aria-label="{{ $groupTitle }}">
            <h2 class="font-semibold text-ink">{{ $groupTitle }} <span class="font-normal text-ink-faint tabular-nums">{{ $groupOrders->count() }}</span></h2>

            @forelse ($groupOrders as $order)
                @php
                    $buyer = $order->buyer;
                    $total = $order->orderItems->sum(fn ($line) => $line->qty * $line->price_at_order);
                @endphp
                <x-card wire:key="order-{{ $order->id }}" x-data x-arrive class="space-y-3 {{ $order->status === 'diproses' ? 'border-warning/40' : '' }}">
                    <div class="flex flex-wrap items-start justify-between gap-3">
                        <div class="min-w-0">
                            <div class="flex flex-wrap items-baseline gap-x-2">
                                <span class="text-lg font-semibold text-ink tabular-nums">#{{ $order->id }}</span>
                                <span class="text-sm text-ink-muted">ambil jam <span class="font-semibold text-ink tabular-nums">{{ substr($order->pickup_time, 0, 5) }}</span></span>
                            </div>
                            <p class="text-sm text-ink">
                                {{ $buyer->name ?? 'Pembeli langsung' }}
                                @if ($buyer->nis)
                                    <span class="text-ink-faint tabular-nums">· {{ $buyer->nis }}</span>
                                @endif
                            </p>
                            @if ($buyer->exists && ($buyer->credit_score < 50 || $buyer->active_reports_count > 0))
                                <p class="mt-0.5 text-xs font-medium text-danger">
                                    Skor {{ $buyer->credit_score }}{{ $buyer->active_reports_count > 0 ? ' · '.$buyer->active_reports_count.' laporan aktif' : '' }}
                                </p>
                            @endif
                        </div>
                        @if ($order->payment_status === 'sudah_bayar')
                            <x-badge>Lunas</x-badge>
                        @else
                            <x-badge variant="warning">Belum bayar</x-badge>
                        @endif
                    </div>

                    <ul class="space-y-1 border-y border-line py-3 text-sm">
                        @foreach ($order->orderItems as $line)
                            <li class="flex justify-between gap-3">
                                <span><span class="font-semibold text-ink tabular-nums">{{ $line->qty }}x</span> <span class="text-ink">{{ $line->menuItem->name ?? 'Menu dihapus' }}</span></span>
                                <span class="text-ink-muted tabular-nums">Rp {{ number_format($line->qty * $line->price_at_order, 0, ',', '.') }}</span>
                            </li>
                        @endforeach
                        <li class="flex justify-between gap-3 pt-1 font-semibold">
                            <span class="text-ink-muted">Total</span>
                            <span class="text-ink tabular-nums">Rp {{ number_format($total, 0, ',', '.') }}</span>
                        </li>
                    </ul>

                    <div class="flex flex-wrap items-center gap-2">
                        <x-button wire:click="cycleStatus({{ $order->id }})">
                            {{ $order->status === 'diproses' ? 'Tandai siap' : 'Tandai sudah diambil' }}
                        </x-button>
                        <x-button variant="secondary" wire:click="togglePayment({{ $order->id }})">
                            {{ $order->payment_status === 'belum_bayar' ? 'Tandai lunas' : 'Batalkan lunas' }}
                        </x-button>

                        @if ($buyer->exists)
                            <div x-data="{ reportOpen: false }" class="w-full sm:ml-auto sm:w-auto">
                                <button type="button" @click="reportOpen = !reportOpen" :aria-expanded="reportOpen.toString()"
                                    class="rounded-md px-2 py-1 text-sm text-ink-faint hover:bg-surface-hover hover:text-danger">
                                    Laporkan pembeli
                                </button>
                                <div x-show="reportOpen" x-cloak class="mt-2 flex gap-2 sm:w-80">
                                    <label for="reason-{{ $order->id }}" class="sr-only">Alasan laporan</label>
                                    <input id="reason-{{ $order->id }}" type="text" wire:model="reportReasons.{{ $order->id }}" placeholder="Contoh: tidak mengambil pesanan" class="field">
                                    <x-button variant="danger" wire:click="reportBuyer({{ $order->id }})"
                                        wire:confirm="Laporkan {{ $buyer->name }}? Skor kreditnya akan berkurang 10 poin.">Lapor</x-button>
                                </div>
                                @error("reason.{$order->id}") <span class="field-error">{{ $message }}</span> @enderror
                            </div>
                        @endif
                    </div>
                </x-card>
            @empty
                <p class="border-y border-line py-5 text-sm text-ink-faint">{{ $emptyText }}</p>
            @endforelse
        </section>
    @endforeach

    @if ($done->isNotEmpty())
        <section x-data="{ doneOpen: false }" aria-label="Sudah diambil">
            <button type="button" @click="doneOpen = !doneOpen" :aria-expanded="doneOpen.toString()" class="flex items-center gap-1.5 font-semibold text-ink">
                <svg class="h-4 w-4 text-ink-faint transition-transform" :class="doneOpen && 'rotate-90'" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" d="m9 6 6 6-6 6" /></svg>
                Sudah diambil <span class="font-normal text-ink-faint tabular-nums">{{ $done->count() }}</span>
            </button>
            <ul x-show="doneOpen" x-cloak class="mt-3 divide-y divide-line border-y border-line">
                @foreach ($done as $order)
                    <li wire:key="done-{{ $order->id }}" class="flex flex-wrap items-center justify-between gap-2 py-2.5 text-sm">
                        <span class="text-ink">
                            <span class="tabular-nums">#{{ $order->id }}</span> · {{ $order->buyer->name ?? 'Pembeli langsung' }}
                        </span>
                        <span class="flex items-center gap-2">
                            @if ($order->payment_status === 'belum_bayar')
                                <x-badge variant="warning">Belum bayar</x-badge>
                                <x-button variant="ghost" size="sm" wire:click="togglePayment({{ $order->id }})">Tandai lunas</x-button>
                            @else
                                <x-badge>Lunas</x-badge>
                            @endif
                        </span>
                    </li>
                @endforeach
            </ul>
        </section>
    @endif
</div>
