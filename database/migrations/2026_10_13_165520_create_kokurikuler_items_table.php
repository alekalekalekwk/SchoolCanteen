<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        Schema::create('kokurikuler_items', function (Blueprint $table) {
            $table->id();
            $table->date('tanggal')->index();
            $table->string('name');
            $table->unsignedInteger('price');
            $table->unsignedInteger('stock_initial');
            $table->unsignedInteger('stock_remaining')->nullable();
            $table->timestamps();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('kokurikuler_items');
    }
};
