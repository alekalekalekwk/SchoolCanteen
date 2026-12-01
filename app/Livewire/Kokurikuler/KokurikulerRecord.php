<?php

namespace App\Livewire\Kokurikuler;

use App\Models\KokurikulerItem;
use Illuminate\Contracts\View\View;
use Livewire\Attributes\Layout;
use Livewire\Component;

#[Layout('components.layouts.app')]
class KokurikulerRecord extends Component
{
    public string $selectedDate = '';

    // Form Tambah Item Baru
    public string $name = '';

    public string $price = '';

    public string $stock_initial = '';

    // Form Stok Sisa per Item ID
    public array $stockRemainingInputs = [];

    public function mount(): void
    {
        $this->selectedDate = now()->toDateString();
    }

    public function addItem(): void
    {
        // Hanya boleh tambah jika tanggal yang dipilih adalah hari ini
        if ($this->selectedDate !== now()->toDateString()) {
            return;
        }

        $this->validate([
            'name' => 'required|string|max:255',
            'price' => 'required|integer|min:100',
            'stock_initial' => 'required|integer|min:1',
        ]);

        KokurikulerItem::create([
            'tanggal' => $this->selectedDate,
            'name' => trim($this->name),
            'price' => (int) $this->price,
            'stock_initial' => (int) $this->stock_initial,
            'stock_remaining' => null,
        ]);

        $this->reset(['name', 'price', 'stock_initial']);
        session()->flash('status', 'Item baru berhasil ditambahkan.');
    }

    public function closeItem(int $itemId): void
    {
        $item = KokurikulerItem::findOrFail($itemId);

        // Hanya boleh tutup di hari jualan yang sama
        if ($item->tanggal->toDateString() !== now()->toDateString()) {
            return;
        }

        $remaining = $this->stockRemainingInputs[$itemId] ?? null;

        if (is_null($remaining) || $remaining === '') {
            $this->addError("stockRemainingInputs.{$itemId}", 'Stok sisa harus diisi.');

            return;
        }

        $remainingInt = (int) $remaining;

        if ($remainingInt < 0 || $remainingInt > $item->stock_initial) {
            $this->addError("stockRemainingInputs.{$itemId}", "Sisa tidak boleh melebihi stok awal ({$item->stock_initial}).");

            return;
        }

        $item->update([
            'stock_remaining' => $remainingInt,
        ]);

        unset($this->stockRemainingInputs[$itemId]);
        session()->flash('status', "Sisa stok {$item->name} disimpan.");
    }

    public function reopenItem(int $itemId): void
    {
        $item = KokurikulerItem::findOrFail($itemId);

        if ($item->tanggal->toDateString() !== now()->toDateString()) {
            return;
        }

        $previousRemaining = $item->stock_remaining;

        $item->update(['stock_remaining' => null]);
        $this->stockRemainingInputs[$itemId] = $previousRemaining;
        session()->flash('status', "Status {$item->name} dibuka kembali.");
    }

    public function setToday(): void
    {
        $this->selectedDate = now()->toDateString();
    }

    public function render(): View
    {
        $items = KokurikulerItem::where('tanggal', $this->selectedDate)
            ->orderBy('id', 'asc')
            ->get();

        $closedItems = $items->filter->is_closed;
        $totalRevenue = $closedItems->sum->revenue;
        $totalSold = $closedItems->sum->items_sold;
        $isToday = $this->selectedDate === now()->toDateString();

        return view('livewire.kokurikuler.kokurikuler-record', compact(
            'items',
            'closedItems',
            'totalRevenue',
            'totalSold',
            'isToday'
        ));
    }
}
