<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    /**
     * Trigger stok: setiap baris order_items yang masuk langsung memotong
     * stok menu_items, dan baris yang dihapus mengembalikan stoknya.
     * Dijalankan di dalam transaksi pemesanan, jadi kalau salah satu tabel
     * gagal, kedua tabel ikut dibatalkan.
     *
     * Sintaks BEGIN ... END berlaku di SQLite dan MySQL.
     */
    public function up(): void
    {
        DB::unprepared('
            CREATE TRIGGER trg_order_items_after_insert
            AFTER INSERT ON order_items
            FOR EACH ROW
            BEGIN
                UPDATE menu_items SET stock_qty = stock_qty - NEW.qty WHERE id = NEW.menu_item_id;
            END
        ');

        DB::unprepared('
            CREATE TRIGGER trg_order_items_after_delete
            AFTER DELETE ON order_items
            FOR EACH ROW
            BEGIN
                UPDATE menu_items SET stock_qty = stock_qty + OLD.qty WHERE id = OLD.menu_item_id;
            END
        ');
    }

    public function down(): void
    {
        DB::unprepared('DROP TRIGGER IF EXISTS trg_order_items_after_insert');
        DB::unprepared('DROP TRIGGER IF EXISTS trg_order_items_after_delete');
    }
};
