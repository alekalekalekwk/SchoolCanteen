<?php

namespace App\Exports;

use App\Models\Order;
use Illuminate\Support\Collection;
use Maatwebsite\Excel\Concerns\FromCollection;
use Maatwebsite\Excel\Concerns\ShouldAutoSize;
use Maatwebsite\Excel\Concerns\WithHeadings;
use Maatwebsite\Excel\Concerns\WithMapping;

class SalesExport implements FromCollection, ShouldAutoSize, WithHeadings, WithMapping
{
    /**
     * @param  Collection<int, Order>  $orders
     */
    public function __construct(private Collection $orders) {}

    /**
     * @return Collection<int, Order>
     */
    public function collection(): Collection
    {
        return $this->orders;
    }

    /**
     * @return array<int, string>
     */
    public function headings(): array
    {
        return ['No. Order', 'Tanggal', 'Jam Ambil', 'Booth', 'Pembeli', 'NIS', 'Menu', 'Total (Rp)', 'Status', 'Pembayaran'];
    }

    /**
     * @param  Order  $order
     * @return array<int, string|int>
     */
    public function map($order): array
    {
        return [
            '#'.$order->id,
            $order->created_at->format('d/m/Y H:i'),
            substr((string) $order->pickup_time, 0, 5),
            $order->booth->name ?? '-',
            $order->buyer->name ?? 'Pembeli langsung',
            $order->buyer->nis ?? '-',
            $order->orderItems->map(fn ($line) => $line->qty.'x '.($line->menuItem->name ?? 'Menu dihapus'))->implode(', '),
            $order->total,
            ucfirst($order->status),
            $order->payment_status === 'sudah_bayar' ? 'Lunas' : 'Belum bayar',
        ];
    }
}
