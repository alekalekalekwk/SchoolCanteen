<?php

namespace Tests\Feature;

use App\Livewire\Admin\BoothManagement;
use App\Livewire\Admin\UserManagement;
use App\Livewire\Pembeli\MenuOrderForm;
use App\Livewire\Penjual\IncomingOrders;
use App\Models\Booth;
use App\Models\CreditReport;
use App\Models\MenuItem;
use App\Models\Order;
use App\Models\OrderItem;
use App\Models\TimeSlot;
use App\Models\User;
use Illuminate\Database\Eloquent\ModelNotFoundException;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Carbon;
use Livewire\Livewire;
use Tests\TestCase;

class SasRequirementsTest extends TestCase
{
    use RefreshDatabase;

    private User $seller;

    private Booth $booth;

    private MenuItem $menu;

    protected function setUp(): void
    {
        parent::setUp();

        $this->seller = User::factory()->create(['role' => 'penjual']);
        $this->booth = Booth::create(['name' => 'Warung Uji', 'owner_id' => $this->seller->id]);
        $this->menu = MenuItem::create(['booth_id' => $this->booth->id, 'name' => 'Nasi Goreng', 'price' => 10000, 'stock_qty' => 10]);
    }

    private function placeOrderFor(User $buyer, int $qty = 1): Order
    {
        $order = Order::create([
            'buyer_id' => $buyer->id,
            'booth_id' => $this->booth->id,
            'pickup_time' => '10:00:00',
            'status' => 'diproses',
            'payment_status' => 'belum_bayar',
        ]);

        OrderItem::create(['order_id' => $order->id, 'menu_item_id' => $this->menu->id, 'qty' => $qty, 'price_at_order' => $this->menu->price]);

        return $order;
    }

    public function test_trigger_cuts_stock_when_order_item_is_inserted_and_restores_it_on_delete(): void
    {
        $order = $this->placeOrderFor(User::factory()->create(['role' => 'pembeli']), 3);

        $this->assertSame(7, $this->menu->fresh()->stock_qty);

        $order->delete();

        $this->assertSame(10, $this->menu->fresh()->stock_qty);
    }

    public function test_placing_an_order_cuts_stock_exactly_once(): void
    {
        Carbon::setTestNow(Carbon::parse('next tuesday 07:00'));
        TimeSlot::create(['type' => 'reguler', 'start_time' => '10:00:00', 'end_time' => '10:15:00', 'sort_order' => 1]);
        $buyer = User::factory()->create(['role' => 'pembeli', 'credit_score' => 100]);

        Livewire::actingAs($buyer)
            ->test(MenuOrderForm::class, ['booth' => $this->booth])
            ->set('pickup_time', '10:00:00')
            ->set("quantities.{$this->menu->id}", 2)
            ->call('placeOrder')
            ->assertHasNoErrors();

        $this->assertSame(8, $this->menu->fresh()->stock_qty);
        $this->assertDatabaseHas('order_items', ['menu_item_id' => $this->menu->id, 'qty' => 2]);
    }

    public function test_admin_can_export_sales_as_pdf_and_excel(): void
    {
        $this->placeOrderFor(User::factory()->create(['role' => 'pembeli']));
        $admin = User::factory()->create(['role' => 'admin']);

        $this->actingAs($admin)->get(route('admin.sales.pdf'))
            ->assertOk()
            ->assertHeader('content-type', 'application/pdf');

        $this->actingAs($admin)->get(route('admin.sales.excel'))
            ->assertOk()
            ->assertDownload('rekap-penjualan-'.now()->format('Y-m-d').'.xlsx');
    }

    public function test_non_admin_cannot_export_sales(): void
    {
        $this->actingAs($this->seller)->get(route('admin.sales.pdf'))->assertForbidden();
    }

    public function test_admin_sales_page_renders(): void
    {
        $this->actingAs(User::factory()->create(['role' => 'admin']))
            ->get(route('admin.sales'))
            ->assertOk()
            ->assertSee('Rekap Penjualan');
    }

    public function test_booth_with_orders_cannot_be_deleted_but_empty_booth_can(): void
    {
        $admin = User::factory()->create(['role' => 'admin']);
        $this->placeOrderFor(User::factory()->create(['role' => 'pembeli']));
        $emptyBooth = Booth::create(['name' => 'Booth Kosong', 'owner_id' => $this->seller->id]);

        Livewire::actingAs($admin)->test(BoothManagement::class)
            ->call('deleteBooth', $this->booth->id)
            ->call('deleteBooth', $emptyBooth->id);

        $this->assertDatabaseHas('booths', ['id' => $this->booth->id]);
        $this->assertDatabaseMissing('booths', ['id' => $emptyBooth->id]);
    }

    public function test_student_search_filters_the_list(): void
    {
        User::factory()->create(['role' => 'pembeli', 'name' => 'Andi Pratama']);
        User::factory()->create(['role' => 'pembeli', 'name' => 'Budi Santoso']);

        Livewire::actingAs(User::factory()->create(['role' => 'admin']))
            ->test(UserManagement::class)
            ->set('search', 'Andi')
            ->assertSee('Andi Pratama')
            ->assertDontSee('Budi Santoso');
    }

    public function test_reset_password_only_targets_students(): void
    {
        $otherAdmin = User::factory()->create(['role' => 'admin']);
        $this->expectException(ModelNotFoundException::class);

        Livewire::actingAs(User::factory()->create(['role' => 'admin']))
            ->test(UserManagement::class)
            ->call('resetPassword', $otherAdmin->id);
    }

    public function test_order_history_shows_active_orders_with_status_track(): void
    {
        $buyer = User::factory()->create(['role' => 'pembeli', 'credit_score' => 100]);
        $order = $this->placeOrderFor($buyer);
        $order->update(['status' => 'siap']);

        $this->actingAs($buyer)
            ->get(route('orders.history'))
            ->assertOk()
            ->assertSee('Sedang berjalan')
            ->assertSee('data-progress-fill', false)
            ->assertSee('data-value="1"', false)
            ->assertSee('Warung Uji');
    }

    public function test_an_order_can_only_be_reported_once(): void
    {
        $buyer = User::factory()->create(['role' => 'pembeli', 'credit_score' => 100]);
        $order = $this->placeOrderFor($buyer);

        Livewire::actingAs($this->seller)->test(IncomingOrders::class)
            ->set("reportReasons.{$order->id}", 'Tidak diambil')
            ->call('reportBuyer', $order->id)
            ->set("reportReasons.{$order->id}", 'Tidak diambil lagi')
            ->call('reportBuyer', $order->id)
            ->assertHasErrors("reason.{$order->id}");

        $this->assertSame(1, CreditReport::count());
        $this->assertSame(90, $buyer->fresh()->credit_score);
    }
}
