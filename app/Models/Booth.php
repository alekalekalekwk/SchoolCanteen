<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Booth extends Model
{
    protected $fillable = ['name', 'description', 'owner_id'];

    /**
     * Warna nampan booth, dipilih tetap berdasarkan id supaya booth yang sama
     * selalu tampil dengan warna yang sama di semua halaman.
     *
     * @return array{bg: string, text: string, soft: string}
     */
    public function getTrayAttribute(): array
    {
        $trays = [
            ['bg' => 'bg-tray-tomato', 'text' => 'text-white', 'soft' => 'border-tray-tomato'],
            ['bg' => 'bg-tray-teal', 'text' => 'text-white', 'soft' => 'border-tray-teal'],
            ['bg' => 'bg-tray-mustard', 'text' => 'text-sun-ink', 'soft' => 'border-tray-mustard'],
            ['bg' => 'bg-tray-leaf', 'text' => 'text-white', 'soft' => 'border-tray-leaf'],
            ['bg' => 'bg-tray-plum', 'text' => 'text-white', 'soft' => 'border-tray-plum'],
            ['bg' => 'bg-tray-sky', 'text' => 'text-white', 'soft' => 'border-tray-sky'],
        ];

        return $trays[($this->id ?? 0) % count($trays)];
    }

    public function owner(): BelongsTo
    {
        return $this->belongsTo(User::class, 'owner_id');
    }

    public function orders(): HasMany
    {
        return $this->hasMany(Order::class);
    }

    public function menuItems(): HasMany
    {
        return $this->hasMany(MenuItem::class);
    }
}
