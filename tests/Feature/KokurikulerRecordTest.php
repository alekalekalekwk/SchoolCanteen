<?php

namespace Tests\Feature;

use App\Livewire\Kokurikuler\KokurikulerRecord;
use App\Models\KokurikulerItem;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Livewire\Livewire;
use Livewire\Volt\Volt;
use Tests\TestCase;

class KokurikulerRecordTest extends TestCase
{
    use RefreshDatabase;

    private function kokurikulerUser(): User
    {
        return User::factory()->create(['role' => 'kokurikuler']);
    }

    public function test_kokurikuler_user_can_open_the_record_page(): void
    {
        $this->actingAs($this->kokurikulerUser())
            ->get(route('kokurikuler.record'))
            ->assertOk()
            ->assertSeeLivewire(KokurikulerRecord::class);
    }

    public function test_other_roles_cannot_open_the_record_page(): void
    {
        $this->actingAs(User::factory()->create(['role' => 'pembeli']))
            ->get(route('kokurikuler.record'))
            ->assertForbidden();
    }

    public function test_kokurikuler_user_is_redirected_to_the_record_page_after_login(): void
    {
        $user = $this->kokurikulerUser();

        Volt::test('pages.auth.login')
            ->set('form.email', $user->email)
            ->set('form.password', 'password')
            ->call('login')
            ->assertRedirect(route('kokurikuler.record', absolute: false));
    }

    public function test_logged_in_kokurikuler_user_opening_login_is_sent_to_their_own_page(): void
    {
        $this->actingAs($this->kokurikulerUser())
            ->get('/login')
            ->assertRedirect(route('kokurikuler.record'));
    }

    public function test_closing_an_item_records_items_sold_and_revenue(): void
    {
        $this->actingAs($this->kokurikulerUser());

        Livewire::test(KokurikulerRecord::class)
            ->set('name', 'Risol Mayo')
            ->set('price', '5000')
            ->set('stock_initial', '30')
            ->call('addItem')
            ->assertHasNoErrors();

        $item = KokurikulerItem::sole();

        Livewire::test(KokurikulerRecord::class)
            ->set("stockRemainingInputs.{$item->id}", '12')
            ->call('closeItem', $item->id)
            ->assertHasNoErrors()
            ->assertViewHas('totalRevenue', 90000)
            ->assertViewHas('totalSold', 18);

        $this->assertSame(12, $item->fresh()->stock_remaining);
    }

    public function test_remaining_stock_cannot_exceed_initial_stock(): void
    {
        $this->actingAs($this->kokurikulerUser());

        $item = KokurikulerItem::create([
            'tanggal' => now()->toDateString(),
            'name' => 'Es Teh',
            'price' => 3000,
            'stock_initial' => 10,
        ]);

        Livewire::test(KokurikulerRecord::class)
            ->set("stockRemainingInputs.{$item->id}", '11')
            ->call('closeItem', $item->id)
            ->assertHasErrors("stockRemainingInputs.{$item->id}");

        $this->assertNull($item->fresh()->stock_remaining);
    }

    public function test_reopening_an_item_keeps_the_previous_remaining_stock_in_the_input(): void
    {
        $this->actingAs($this->kokurikulerUser());

        $item = KokurikulerItem::create([
            'tanggal' => now()->toDateString(),
            'name' => 'Es Teh',
            'price' => 3000,
            'stock_initial' => 10,
            'stock_remaining' => 4,
        ]);

        Livewire::test(KokurikulerRecord::class)
            ->call('reopenItem', $item->id)
            ->assertSet("stockRemainingInputs.{$item->id}", 4);

        $this->assertNull($item->fresh()->stock_remaining);
    }

    public function test_items_from_a_past_date_cannot_be_changed(): void
    {
        $this->actingAs($this->kokurikulerUser());

        $item = KokurikulerItem::create([
            'tanggal' => now()->subDay()->toDateString(),
            'name' => 'Es Teh',
            'price' => 3000,
            'stock_initial' => 10,
        ]);

        Livewire::test(KokurikulerRecord::class)
            ->set('selectedDate', now()->subDay()->toDateString())
            ->set('name', 'Barang Baru')
            ->set('price', '2000')
            ->set('stock_initial', '5')
            ->call('addItem')
            ->set("stockRemainingInputs.{$item->id}", '3')
            ->call('closeItem', $item->id);

        $this->assertSame(1, KokurikulerItem::count());
        $this->assertNull($item->fresh()->stock_remaining);
    }
}
