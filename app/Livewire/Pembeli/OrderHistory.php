<?php

namespace App\Livewire\Pembeli;

use App\Models\Order;
use Illuminate\Support\Facades\Auth;
use Livewire\Attributes\Layout;
use Livewire\Component;

#[Layout('components.layouts.app')]
class OrderHistory extends Component
{
    public $tab = 'aktif';

    public function render()
    {
        $orders = Order::where('buyer_id', Auth::id())
            ->with(['booth', 'orderItems.menuItem'])
            ->latest()
            ->get();

        return view('livewire.pembeli.order-history', [
            'activeOrders' => $orders->whereIn('status', ['diproses', 'siap']),
            'historyOrders' => $orders->where('status', 'selesai'),
        ]);
    }

    public function getCreditScoreProperty()
    {
        return Auth::user()->credit_score;
    }
}
