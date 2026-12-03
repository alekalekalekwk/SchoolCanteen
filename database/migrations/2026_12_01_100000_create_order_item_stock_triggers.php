<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    /**
     * Insert order_items memotong stok menu_items, delete mengembalikannya.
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
