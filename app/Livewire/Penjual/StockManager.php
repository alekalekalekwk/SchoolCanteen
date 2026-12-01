<?php

namespace App\Livewire\Penjual;

use App\Models\Booth;
use App\Models\MenuItem;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Livewire\Attributes\Layout;
use Livewire\Component;
use Livewire\WithFileUploads;

#[Layout('components.layouts.app')]
class StockManager extends Component
{
    use WithFileUploads;

    public array $stock = [];

    public array $originalStock = [];

    // New Menu form fields
    public $newName = '';

    public $newPrice;

    public $newStock = 0;

    public $newPhoto;

    // Edit nama & harga menu
    public ?int $editingDetailsId = null;

    public string $editName = '';

    public $editPrice = '';

    // Photo replace
    public $newPhotos = [];

    public $editingItem = null;

    public function mount()
    {
        $this->refreshStock();
    }

    public function refreshStock()
    {
        $items = MenuItem::whereHas('booth', fn ($q) => $q->where('owner_id', Auth::id()))->get();
        foreach ($items as $item) {
            $this->stock[$item->id] = $item->stock_qty;
            $this->originalStock[$item->id] = $item->stock_qty;
        }
    }

    public function saveStock(int $menuItemId)
    {
        $this->validate([
            "stock.$menuItemId" => 'required|integer|min:0',
        ]);

        $delta = $this->stock[$menuItemId] - ($this->originalStock[$menuItemId] ?? 0);

        if ($delta === 0) {
            return;
        }

        DB::transaction(function () use ($menuItemId, $delta) {
            $menuItem = MenuItem::where('id', $menuItemId)->lockForUpdate()->firstOrFail();
            $this->authorize('update', $menuItem);

            if ($delta > 0) {
                $menuItem->increment('stock_qty', $delta);
            } else {
                $menuItem->decrement('stock_qty', abs($delta));
            }

            $menuItem->refresh();
            $this->stock[$menuItemId] = $menuItem->stock_qty;
            $this->originalStock[$menuItemId] = $menuItem->stock_qty;
        });

        $this->dispatch('notify', message: 'Stok berhasil diperbarui.');
    }

    public function replacePhoto(int $menuItemId)
    {
        $this->validate([
            "newPhotos.$menuItemId" => 'required|image|max:2048',
        ]);

        $item = MenuItem::findOrFail($menuItemId);
        $this->authorize('update', $item);

        if ($item->photo && Storage::disk('public')->exists($item->photo)) {
            Storage::disk('public')->delete($item->photo);
        }

        $path = $this->newPhotos[$menuItemId]->store('menu-photos', 'public');
        $item->update(['photo' => $path]);

        $this->newPhotos[$menuItemId] = null;
        $this->editingItem = null;
        $this->dispatch('notify', message: 'Foto berhasil diganti.');
    }

    public function editDetails(int $menuItemId): void
    {
        $item = MenuItem::findOrFail($menuItemId);
        $this->authorize('update', $item);

        $this->editingDetailsId = $item->id;
        $this->editName = $item->name;
        $this->editPrice = $item->price;
    }

    public function updateDetails(): void
    {
        $this->validate([
            'editName' => 'required|string|max:255',
            'editPrice' => 'required|integer|min:0',
        ]);

        $item = MenuItem::findOrFail($this->editingDetailsId);
        $this->authorize('update', $item);

        $item->update([
            'name' => $this->editName,
            'price' => (int) $this->editPrice,
        ]);

        $this->cancelDetails();
        $this->dispatch('notify', message: 'Menu berhasil diperbarui.');
    }

    public function cancelDetails(): void
    {
        $this->reset(['editingDetailsId', 'editName', 'editPrice']);
    }

    public function deleteMenuItem(int $menuItemId): void
    {
        $item = MenuItem::findOrFail($menuItemId);
        $this->authorize('update', $item);

        if ($item->orderItems()->exists()) {
            session()->flash('error', "{$item->name} sudah pernah dipesan, jadi tidak bisa dihapus. Ubah stoknya menjadi 0 agar tidak tampil.");

            return;
        }

        if ($item->photo && Storage::disk('public')->exists($item->photo)) {
            Storage::disk('public')->delete($item->photo);
        }

        $item->delete();
        unset($this->stock[$menuItemId], $this->originalStock[$menuItemId]);
        $this->dispatch('notify', message: 'Menu berhasil dihapus.');
    }

    public function addMenuItem()
    {
        $this->validate([
            'newName' => 'required|string|max:255',
            'newPrice' => 'required|integer|min:0',
            'newStock' => 'required|integer|min:0',
            'newPhoto' => 'nullable|image|max:2048',
        ]);

        $booth = Booth::where('owner_id', Auth::id())->first();
        abort_if(! $booth, 403, 'Anda belum memiliki booth untuk menambah menu.');

        $photoPath = null;
        if ($this->newPhoto) {
            $photoPath = $this->newPhoto->store('menu-photos', 'public');
        }

        $item = MenuItem::create([
            'booth_id' => $booth->id,
            'name' => $this->newName,
            'price' => $this->newPrice,
            'stock_qty' => $this->newStock,
            'photo' => $photoPath,
        ]);

        $this->stock[$item->id] = $item->stock_qty;
        $this->originalStock[$item->id] = $item->stock_qty;
        $this->reset(['newName', 'newPrice', 'newStock', 'newPhoto']);
        session()->flash('message', 'Menu baru berhasil ditambahkan.');
    }

    public function render()
    {
        $items = MenuItem::whereHas('booth', fn ($q) => $q->where('owner_id', Auth::id()))->with('booth')->get();

        return view('livewire.penjual.stock-manager', [
            'items' => $items,
        ]);
    }
}
