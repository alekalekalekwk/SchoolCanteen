<?php

namespace App\Livewire\Admin;

use App\Models\Booth;
use App\Models\Order;
use Illuminate\Contracts\View\View;
use Livewire\Attributes\Layout;
use Livewire\Component;

#[Layout('components.layouts.app')]
class SalesReport extends Component
{
    public string $from = '';

    public string $to = '';

    public string $boothId = '';

    public function mount(): void
    {
        $this->from = now()->startOfMonth()->toDateString();
        $this->to = now()->toDateString();
    }

    public function render(): View
    {
        $boothId = $this->boothId !== '' ? (int) $this->boothId : null;

        $orders = Order::salesReport($this->from ?: null, $this->to ?: null, $boothId)->get();

        $revenueByBooth = $orders->groupBy('booth_id')
            ->map(fn ($boothOrders) => [
                'label' => $boothOrders->first()->booth->name ?? '-',
                'value' => $boothOrders->sum->total,
                // Warna batang sama dengan warna nampan booth di halaman lain.
                'color' => '--color-'.str_replace('bg-', '', $boothOrders->first()->booth?->tray['bg'] ?? 'bg-accent'),
            ])
            ->sortByDesc('value')
            ->values();

        return view('livewire.admin.sales-report', [
            'orders' => $orders,
            'booths' => Booth::orderBy('name')->get(),
            'grandTotal' => $orders->sum->total,
            'paidTotal' => $orders->where('payment_status', 'sudah_bayar')->sum->total,
            'chartLabels' => $revenueByBooth->pluck('label'),
            'chartValues' => $revenueByBooth->pluck('value'),
            'chartColors' => $revenueByBooth->pluck('color'),
            'exportQuery' => array_filter(['from' => $this->from, 'to' => $this->to, 'booth' => $this->boothId]),
        ]);
    }
}
