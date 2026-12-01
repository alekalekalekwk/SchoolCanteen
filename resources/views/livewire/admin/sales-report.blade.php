<div class="space-y-6">
    <x-page-header title="Rekap Penjualan"
        description="Pendapatan pesanan per periode dan per booth. Hasil filter bisa diunduh sebagai PDF atau Excel." />

    <div class="flex flex-col gap-3 sm:flex-row sm:flex-wrap sm:items-end">
        <div>
            <label for="sales-from" class="field-label">Dari tanggal</label>
            <input id="sales-from" type="date" wire:model.live="from" class="field">
        </div>
        <div>
            <label for="sales-to" class="field-label">Sampai tanggal</label>
            <input id="sales-to" type="date" wire:model.live="to" class="field">
        </div>
        <div>
            <label for="sales-booth" class="field-label">Booth</label>
            <select id="sales-booth" wire:model.live="boothId" class="field sm:w-52">
                <option value="">Semua booth</option>
                @foreach ($booths as $booth)
                    <option value="{{ $booth->id }}">{{ $booth->name }}</option>
                @endforeach
            </select>
        </div>
        <div class="flex gap-2 sm:ml-auto">
            <a href="{{ route('admin.sales.pdf', $exportQuery) }}"
                class="inline-flex items-center rounded-md border border-line-strong bg-surface px-3.5 py-2 text-sm font-medium text-ink hover:bg-surface-subtle">Unduh PDF</a>
            <a href="{{ route('admin.sales.excel', $exportQuery) }}"
                class="inline-flex items-center rounded-md bg-accent px-3.5 py-2 text-sm font-medium text-white hover:bg-accent-hover">Unduh Excel</a>
        </div>
    </div>

    <dl class="grid grid-cols-3 divide-x divide-line border-y border-line">
        <div class="py-3 pr-3">
            <dt class="text-xs text-ink-faint">Pesanan</dt>
            <dd x-data x-count data-value="{{ $orders->count() }}" class="figure text-2xl font-bold text-ink">{{ $orders->count() }}</dd>
        </div>
        <div class="px-3 py-3">
            <dt class="text-xs text-ink-faint">Total pendapatan</dt>
            <dd x-data x-count data-prefix="Rp " data-value="{{ $grandTotal }}" class="figure text-2xl font-bold text-accent">Rp {{ number_format($grandTotal, 0, ',', '.') }}</dd>
        </div>
        <div class="py-3 pl-3">
            <dt class="text-xs text-ink-faint">Sudah dibayar</dt>
            <dd x-data x-count data-prefix="Rp " data-value="{{ $paidTotal }}" class="figure text-2xl font-bold text-success">Rp {{ number_format($paidTotal, 0, ',', '.') }}</dd>
        </div>
    </dl>

    <section aria-labelledby="sales-chart-title" class="space-y-2">
        <h2 id="sales-chart-title" class="font-semibold text-ink">Pendapatan per booth</h2>
        @if ($chartValues->isEmpty())
            <p class="border-y border-line py-6 text-sm text-ink-faint">Belum ada data untuk ditampilkan.</p>
        @else
            <div wire:key="sales-chart-{{ md5($chartLabels->toJson().$chartValues->toJson()) }}"
                x-data="salesChart(@js($chartLabels), @js($chartValues))" class="h-64">
                <canvas x-ref="canvas" role="img" aria-label="Grafik batang pendapatan per booth"></canvas>
            </div>
        @endif
    </section>

    <section aria-labelledby="sales-table-title" class="space-y-2">
        <h2 id="sales-table-title" class="font-semibold text-ink">Daftar pesanan</h2>
        @if ($orders->isEmpty())
            <p class="border-y border-line py-6 text-sm text-ink-faint">Tidak ada pesanan pada periode ini.</p>
        @else
            <div class="overflow-x-auto border-y border-line">
                <table class="data-table">
                    <thead>
                        <tr>
                            <th>No.</th>
                            <th>Tanggal</th>
                            <th>Booth</th>
                            <th>Pembeli</th>
                            <th>Status</th>
                            <th class="text-right">Total</th>
                        </tr>
                    </thead>
                    <tbody>
                        @foreach ($orders as $order)
                            <tr wire:key="sale-{{ $order->id }}">
                                <td class="tabular-nums">#{{ $order->id }}</td>
                                <td class="whitespace-nowrap text-ink-muted tabular-nums">{{ $order->created_at->format('d/m/Y H:i') }}</td>
                                <td>{{ $order->booth->name ?? '-' }}</td>
                                <td class="text-ink-muted">{{ $order->buyer->name ?? 'Pembeli langsung' }}</td>
                                <td>
                                    <span class="text-ink-muted">{{ ucfirst($order->status) }}</span>
                                    @if ($order->payment_status === 'belum_bayar')
                                        <x-badge variant="warning">Belum bayar</x-badge>
                                    @endif
                                </td>
                                <td class="text-right font-medium tabular-nums">Rp {{ number_format($order->total, 0, ',', '.') }}</td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
        @endif
    </section>
</div>
