<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class KokurikulerItem extends Model
{
    protected $fillable = ['tanggal', 'name', 'price', 'stock_initial', 'stock_remaining'];

    protected $casts = [
        'tanggal' => 'date:Y-m-d',
    ];

    public function getIsClosedAttribute(): bool
    {
        return ! is_null($this->stock_remaining);
    }

    public function getItemsSoldAttribute(): ?int
    {
        return $this->is_closed ? max(0, $this->stock_initial - $this->stock_remaining) : null;
    }

    public function getRevenueAttribute(): ?int
    {
        return $this->is_closed ? ($this->items_sold * $this->price) : null;
    }
}
