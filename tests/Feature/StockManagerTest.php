<?php

namespace Tests\Feature;

use App\Livewire\Penjual\StockManager;
use App\Models\Booth;
use App\Models\MenuItem;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Livewire\Livewire;
use Tests\TestCase;

class StockManagerTest extends TestCase
{
    use RefreshDatabase;

    private User $seller;

    private MenuItem $menu;

    protected function setUp(): void
    {
        parent::setUp();

        $this->seller = User::factory()->create(['role' => 'penjual']);
        $booth = Booth::create(['name' => 'Warung Uji', 'owner_id' => $this->seller->id]);
        $this->menu = MenuItem::create(['booth_id' => $booth->id, 'name' => 'Nasi Goreng', 'price' => 10000, 'stock_qty' => 0]);
    }

    public function test_stock_tab_is_default_and_menu_tab_holds_the_add_form(): void
    {
        Livewire::actingAs($this->seller)
            ->test(StockManager::class)
            ->assertSet('tab', 'stok')
            ->assertSee('Habis, tidak tampil untuk dipesan')
            ->assertDontSee('Tambah menu</h2>', false)
            ->set('tab', 'menu')
            ->assertSee('Tambah menu</h2>', false)
            ->assertDontSee('Habis, tidak tampil untuk dipesan');
    }

    public function test_unknown_tab_falls_back_to_stock(): void
    {
        Livewire::actingAs($this->seller)
            ->withQueryParams(['tab' => 'lain'])
            ->test(StockManager::class)
            ->assertSet('tab', 'stok');
    }

    public function test_edit_form_updates_name_price_and_photo_together(): void
    {
        Storage::fake('public');

        Livewire::actingAs($this->seller)
            ->test(StockManager::class)
            ->call('editDetails', $this->menu->id)
            ->set('editName', 'Nasi Goreng Spesial')
            ->set('editPrice', 12000)
            ->set('editPhoto', UploadedFile::fake()->image('nasi.jpg'))
            ->call('updateDetails')
            ->assertHasNoErrors()
            ->assertSet('editingDetailsId', null);

        $this->menu->refresh();
        $this->assertSame('Nasi Goreng Spesial', $this->menu->name);
        $this->assertSame(12000, $this->menu->price);
        Storage::disk('public')->assertExists($this->menu->photo);
    }

    public function test_seller_cannot_edit_another_booths_menu(): void
    {
        $other = User::factory()->create(['role' => 'penjual']);

        Livewire::actingAs($other)
            ->test(StockManager::class)
            ->call('editDetails', $this->menu->id)
            ->assertForbidden();
    }
}
