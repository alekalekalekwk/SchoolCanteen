<div wire:poll.10s class="space-y-6">
    @php $score = $this->creditScore; @endphp

    <x-page-header title="Pesanan Saya" description="Status pesanan diperbarui otomatis. Ambil pesanan saat statusnya Siap diambil.">
        <x-slot:actions>
            @php
                $scoreTone = $score < 50 ? 'danger' : ($score < 80 ? 'warning' : 'success');
                $scoreBar = ['danger' => 'bg-danger', 'warning' => 'bg-sun', 'success' => 'bg-success'][$scoreTone];
                $scoreText = ['danger' => 'text-danger', 'warning' => 'text-warning', 'success' => 'text-success'][$scoreTone];
            @endphp
            <div class="w-full rounded-lg border px-4 py-3 sm:w-56 {{ $score < 50 ? 'border-danger/30 bg-danger-soft' : 'border-line bg-surface' }}">
                <div class="flex items-baseline justify-between gap-3">
                    <p class="text-xs text-ink-faint">Skor kredit</p>
                    <p class="figure text-2xl font-bold {{ $scoreText }}"><span x-data x-count data-value="{{ $score }}">{{ $score }}</span><span class="text-sm font-medium text-ink-faint">/100</span></p>
                </div>
                <div class="mt-2 h-1.5 overflow-hidden rounded-full bg-surface-hover" role="meter" aria-valuemin="0" aria-valuemax="100" aria-valuenow="{{ $score }}" aria-label="Skor kredit">
                    <div class="h-full rounded-full {{ $scoreBar }}" style="width: {{ max(0, min(100, $score)) }}%"></div>
                </div>
            </div>
        </x-slot:actions>
    </x-page-header>

    @if ($score < 50)
        <p class="rounded-md bg-danger-soft px-4 py-3 text-sm text-danger">
            Skor kreditmu rendah karena ada laporan dari penjual. Ambil dan bayar pesanan tepat waktu supaya tidak dilaporkan lagi.
        </p>
    @endif

    @php
        $tabs = [
            'aktif' => ['Sedang berjalan', $activeOrders],
            'selesai' => ['Selesai', $historyOrders],
        ];
        $orders = $tabs[$tab][1] ?? collect();
    @endphp

    <div class="scrollbar-none flex gap-1 overflow-x-auto border-b border-line" role="tablist">
        @foreach ($tabs as $key => [$label, $tabOrders])
            <button type="button" role="tab" aria-selected="{{ $tab === $key ? 'true' : 'false' }}" wire:click="$set('tab', '{{ $key }}')"
                class="-mb-px flex items-center gap-1.5 whitespace-nowrap border-b-2 px-3 py-2 text-sm font-medium transition-colors {{ $tab === $key ? 'border-accent text-ink' : 'border-transparent text-ink-muted hover:text-ink' }}">
                {{ $label }}
                <span class="rounded px-1.5 text-xs tabular-nums {{ $tab === $key ? 'bg-accent-soft text-accent-hover' : 'bg-surface-hover text-ink-faint' }}">{{ $tabOrders->count() }}</span>
            </button>
        @endforeach
    </div>

    @if ($orders->isEmpty())
        <div class="py-10 text-center">
            <p class="text-sm text-ink-muted">
                {{ $tab === 'selesai' ? 'Belum ada pesanan yang selesai.' : 'Tidak ada pesanan di sini.' }}
            </p>
            @if ($tab !== 'selesai')
                <a href="{{ route('dashboard') }}" wire:navigate class="link-button link-button-primary mt-4">Pilih booth</a>
            @endif
        </div>
    @else
        <ul class="space-y-3">
            @foreach ($orders as $order)
                @php $total = $order->orderItems->sum(fn ($line) => $line->qty * $line->price_at_order); @endphp
                <li wire:key="order-{{ $order->id }}">
                    <x-card class="{{ $order->status === 'siap' ? 'border-success/40' : '' }}">
                        <div class="flex items-start justify-between gap-3">
                            <div class="min-w-0">
                                <p class="font-semibold text-ink">{{ $order->booth->name }}</p>
                                <p class="text-xs text-ink-faint tabular-nums">Order #{{ $order->id }}</p>
                            </div>
                            <div class="flex shrink-0 flex-wrap justify-end gap-1.5">
                                @if ($order->status === 'siap')
                                    <x-badge variant="success">Siap diambil</x-badge>
                                @elseif ($order->status === 'diproses')
                                    <x-badge variant="warning">Diproses</x-badge>
                                @else
                                    <x-badge>Selesai</x-badge>
                                @endif

                                @if ($order->payment_status === 'sudah_bayar')
                                    <x-badge>Lunas</x-badge>
                                @else
                                    <x-badge variant="warning">Belum bayar</x-badge>
                                @endif
                            </div>
                        </div>

                        @php
                            $steps = ['diproses' => 'Diproses', 'siap' => 'Siap diambil', 'selesai' => 'Selesai'];
                            $currentStep = array_search($order->status, array_keys($steps), true) ?: 0;
                        @endphp
                        <div x-data x-progress data-value="{{ $currentStep }}" class="mt-4" aria-label="Status pesanan: {{ $steps[$order->status] ?? $order->status }}">
                            <div class="relative mx-1.5 h-1.5 rounded-full bg-surface-hover">
                                <div data-progress-fill class="absolute inset-y-0 left-0 rounded-full {{ $order->status === 'diproses' ? 'bg-sun' : 'bg-success' }}" style="width: {{ $currentStep * 50 }}%"></div>
                                <div class="absolute inset-0 flex items-center justify-between">
                                    @foreach (array_values($steps) as $index => $stepLabel)
                                        <span data-progress-step class="-mx-1.5 h-3.5 w-3.5 rounded-full border-2 border-surface {{ $index <= $currentStep ? ($order->status === 'diproses' ? 'bg-sun' : 'bg-success') : 'bg-line-strong' }}"></span>
                                    @endforeach
                                </div>
                            </div>
                            <div class="mt-2 flex justify-between text-xs" aria-hidden="true">
                                @foreach (array_values($steps) as $index => $stepLabel)
                                    <span class="{{ $index === $currentStep ? 'font-semibold text-ink' : 'text-ink-faint' }}">{{ $stepLabel }}</span>
                                @endforeach
                            </div>
                        </div>

                        <ul class="mt-4 space-y-1 text-sm">
                            @foreach ($order->orderItems as $line)
                                <li class="flex justify-between gap-3">
                                    <span class="text-ink-muted">{{ $line->qty }}x {{ $line->menuItem->name ?? 'Menu dihapus' }}</span>
                                    <span class="text-ink tabular-nums">Rp {{ number_format($line->qty * $line->price_at_order, 0, ',', '.') }}</span>
                                </li>
                            @endforeach
                        </ul>

                        <div class="mt-3 flex items-center justify-between border-t border-line pt-3 text-sm">
                            <span class="text-ink-muted">Ambil jam <span class="font-semibold text-ink tabular-nums">{{ substr($order->pickup_time, 0, 5) }}</span></span>
                            <span class="font-semibold text-ink tabular-nums">Rp {{ number_format($total, 0, ',', '.') }}</span>
                        </div>
                    </x-card>
                </li>
            @endforeach
        </ul>
    @endif
</div>
