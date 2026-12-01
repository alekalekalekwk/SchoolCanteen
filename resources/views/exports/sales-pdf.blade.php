<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="utf-8">
    <title>Rekap Penjualan Kantin</title>
    <style>
        body { font-family: DejaVu Sans, sans-serif; font-size: 10px; color: #1f1f1f; }
        h1 { font-size: 16px; margin: 0 0 4px; }
        .meta { color: #6b6b6b; margin-bottom: 12px; }
        table { width: 100%; border-collapse: collapse; }
        th, td { border: 1px solid #d9d9d9; padding: 5px 6px; text-align: left; vertical-align: top; }
        th { background: #f2f2f2; }
        .num { text-align: right; white-space: nowrap; }
        tfoot td { font-weight: bold; }
    </style>
</head>
<body>
    <h1>Rekap Penjualan Kantin</h1>
    <p class="meta">
        Periode: {{ $filters['from'] ? \Carbon\Carbon::parse($filters['from'])->format('d/m/Y') : 'awal' }}
        s.d. {{ $filters['to'] ? \Carbon\Carbon::parse($filters['to'])->format('d/m/Y') : 'sekarang' }}
        · Booth: {{ $filters['booth'] ?? 'Semua' }}
        · Dicetak {{ now()->format('d/m/Y H:i') }}
    </p>

    <table>
        <thead>
            <tr>
                <th>No.</th>
                <th>Tanggal</th>
                <th>Booth</th>
                <th>Pembeli</th>
                <th>Menu</th>
                <th>Status</th>
                <th>Bayar</th>
                <th class="num">Total</th>
            </tr>
        </thead>
        <tbody>
            @forelse ($orders as $order)
                <tr>
                    <td>#{{ $order->id }}</td>
                    <td>{{ $order->created_at->format('d/m/Y H:i') }}</td>
                    <td>{{ $order->booth->name ?? '-' }}</td>
                    <td>{{ $order->buyer->name ?? 'Pembeli langsung' }}</td>
                    <td>{{ $order->orderItems->map(fn ($line) => $line->qty.'x '.($line->menuItem->name ?? 'Menu dihapus'))->implode(', ') }}</td>
                    <td>{{ ucfirst($order->status) }}</td>
                    <td>{{ $order->payment_status === 'sudah_bayar' ? 'Lunas' : 'Belum' }}</td>
                    <td class="num">Rp {{ number_format($order->total, 0, ',', '.') }}</td>
                </tr>
            @empty
                <tr><td colspan="8">Tidak ada pesanan pada periode ini.</td></tr>
            @endforelse
        </tbody>
        <tfoot>
            <tr>
                <td colspan="7">Total ({{ $orders->count() }} pesanan)</td>
                <td class="num">Rp {{ number_format($grandTotal, 0, ',', '.') }}</td>
            </tr>
        </tfoot>
    </table>
</body>
</html>
