<div class="space-y-6">
    <x-page-header title="Laporan Pelanggaran"
        description="Laporan dari penjual terhadap siswa. Membatalkan laporan akan mengembalikan skor kredit siswa." />

    <x-flash />

    <div class="flex items-center gap-2">
        <label for="status-filter" class="text-sm text-ink-faint">Status</label>
        <select id="status-filter" wire:model.live="statusFilter" class="field w-44">
            <option value="semua">Semua</option>
            <option value="aktif">Aktif</option>
            <option value="dibatalkan">Dibatalkan</option>
        </select>
    </div>

    @php $activeCount = $reports->where('status', 'aktif')->count(); @endphp
    <p class="text-sm text-ink-muted">
        <span class="font-medium text-ink tabular-nums">{{ $activeCount }}</span> laporan aktif dari
        <span class="tabular-nums">{{ $reports->count() }}</span> laporan.
    </p>

    @if ($reports->isEmpty())
        <x-card variant="subtle" class="py-10 text-center">
            <p class="text-sm text-ink-muted">Belum ada laporan pelanggaran.</p>
        </x-card>
    @else
        {{-- Tabel untuk layar lebar --}}
        <div class="hidden overflow-x-auto border-y border-line md:block">
            <table class="data-table">
                <thead>
                    <tr>
                        <th>Siswa</th>
                        <th>Pelapor</th>
                        <th>Order</th>
                        <th>Alasan</th>
                        <th>Status</th>
                        <th class="text-right">Potongan</th>
                        <th><span class="sr-only">Aksi</span></th>
                    </tr>
                </thead>
                <tbody>
                    @foreach ($reports as $report)
                        <tr wire:key="report-{{ $report->id }}">
                            <td>
                                <div class="whitespace-nowrap font-medium text-ink">{{ $report->reportedUser->name }}</div>
                                <div class="text-xs text-ink-faint tabular-nums">{{ $report->reportedUser->nis ?? 'Tanpa NIS' }}</div>
                            </td>
                            <td class="text-ink-muted">{{ $report->reporter->name }}</td>
                            <td class="text-ink-muted tabular-nums">{{ $report->order ? '#'.$report->order->id : '-' }}</td>
                            <td class="max-w-xs">
                                <p class="line-clamp-2 text-ink-muted" title="{{ $report->reason }}">{{ $report->reason }}</p>
                            </td>
                            <td>
                                @if ($report->status === 'aktif')
                                    <x-badge variant="danger">Aktif</x-badge>
                                @else
                                    <x-badge>Dibatalkan</x-badge>
                                @endif
                            </td>
                            <td class="text-right font-medium tabular-nums {{ $report->status === 'aktif' ? 'text-danger' : 'text-ink-faint line-through' }}">
                                -{{ $report->score_deduction }}
                            </td>
                            <td class="text-right">
                                @if ($report->status === 'aktif')
                                    <x-button variant="secondary" size="sm" wire:click="cancelReport({{ $report->id }})"
                                        wire:confirm="Batalkan laporan ini dan kembalikan {{ $report->score_deduction }} poin ke {{ $report->reportedUser->name }}?">
                                        Batalkan
                                    </x-button>
                                @endif
                            </td>
                        </tr>
                    @endforeach
                </tbody>
            </table>
        </div>

        {{-- Daftar untuk HP --}}
        <ul class="divide-y divide-line border-y border-line md:hidden">
            @foreach ($reports as $report)
                <li wire:key="report-m-{{ $report->id }}" class="space-y-2 py-4">
                    <div class="flex items-start justify-between gap-3">
                        <div class="min-w-0">
                            <p class="font-medium text-ink">{{ $report->reportedUser->name }}</p>
                            <p class="text-xs text-ink-faint">
                                Dilaporkan {{ $report->reporter->name }}{{ $report->order ? ' · Order #'.$report->order->id : '' }}
                            </p>
                        </div>
                        @if ($report->status === 'aktif')
                            <x-badge variant="danger">Aktif -{{ $report->score_deduction }}</x-badge>
                        @else
                            <x-badge>Dibatalkan</x-badge>
                        @endif
                    </div>
                    <p class="text-sm text-ink-muted">{{ $report->reason }}</p>
                    @if ($report->status === 'aktif')
                        <x-button variant="secondary" size="sm" wire:click="cancelReport({{ $report->id }})"
                            wire:confirm="Batalkan laporan ini dan kembalikan {{ $report->score_deduction }} poin ke {{ $report->reportedUser->name }}?">
                            Batalkan laporan
                        </x-button>
                    @endif
                </li>
            @endforeach
        </ul>
    @endif
</div>
