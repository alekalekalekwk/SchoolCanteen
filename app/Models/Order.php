<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Order extends Model
{
    protected $fillable = ['buyer_id', 'booth_id', 'pickup_time', 'status', 'payment_status', 'order_type'];

    public function buyer(): BelongsTo
    {
        return $this->belongsTo(User::class, 'buyer_id')->withDefault();
    }

    public function booth(): BelongsTo
    {
        return $this->belongsTo(Booth::class);
    }

    public function orderItems(): HasMany
    {
        return $this->hasMany(OrderItem::class);
    }

    /**
     * Filter rekap penjualan: rentang tanggal dan booth (semuanya opsional).
     */
    public function scopeSalesReport(Builder $query, ?string $from = null, ?string $to = null, ?int $boothId = null): Builder
    {
        return $query
            ->with(['buyer', 'booth', 'orderItems.menuItem'])
            ->when($from, fn (Builder $q) => $q->whereDate('created_at', '>=', $from))
            ->when($to, fn (Builder $q) => $q->whereDate('created_at', '<=', $to))
            ->when($boothId, fn (Builder $q) => $q->where('booth_id', $boothId))
            ->orderByDesc('created_at');
    }

    public function getTotalAttribute(): int
    {
        return (int) $this->orderItems->sum(fn (OrderItem $line) => $line->qty * $line->price_at_order);
    }
}
