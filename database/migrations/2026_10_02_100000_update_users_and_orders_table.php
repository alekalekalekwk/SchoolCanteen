<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Add the kokurikuler role and prepare orders for walk-in (POS) sales.
     */
    public function up(): void
    {
        Schema::table('users', function (Blueprint $table) {
            $table->enum('role', ['admin', 'penjual', 'pembeli', 'kokurikuler'])->default('pembeli')->change();
        });

        Schema::table('orders', function (Blueprint $table) {
            $table->foreignId('buyer_id')->nullable()->change();
            $table->enum('order_type', ['preorder', 'pos'])->default('preorder')->after('buyer_id');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        // Revert the role enum first: it fails while kokurikuler users still exist,
        // and failing here leaves the orders table untouched.
        Schema::table('users', function (Blueprint $table) {
            $table->enum('role', ['admin', 'penjual', 'pembeli'])->default('pembeli')->change();
        });

        Schema::table('orders', function (Blueprint $table) {
            $table->dropColumn('order_type');
            $table->foreignId('buyer_id')->nullable(false)->change();
        });
    }
};
