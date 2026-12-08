<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Customer extends Model
{
    protected $fillable = ['code', 'name', 'type', 'phone', 'address', 'notes'];

    public function salesOrders(): HasMany
    {
        return $this->hasMany(SalesOrder::class);
    }

    /**
     * Ambil daftar pelanggan terbaik berdasarkan total belanja (amount), frekuensi beli (frequency), atau total berat (weight).
     */
    public static function topRanked(string $sort = 'amount', string $period = 'all', ?int $limit = 5)
    {
        $applyPeriod = function ($q) use ($period) {
            if ($period === 'month') {
                $q->whereBetween('order_date', [
                    now()->startOfMonth()->toDateString(),
                    now()->endOfMonth()->toDateString(),
                ]);
            } elseif ($period === 'year') {
                $q->whereYear('order_date', now()->year);
            }
        };

        $customers = static::withCount(['salesOrders as rank_orders_count' => $applyPeriod])
            ->withSum(['salesOrders as rank_total_amount' => $applyPeriod], 'total_amount')
            ->withSum(['salesOrders as rank_total_weight' => $applyPeriod], 'total_weight_kg')
            ->get()
            ->filter(fn ($c) => (int) ($c->rank_orders_count ?? 0) > 0)
            ->sort(function ($a, $b) use ($sort) {
                $cmp = match ($sort) {
                    'frequency' => ((int) $b->rank_orders_count <=> (int) $a->rank_orders_count)
                        ?: ((float) $b->rank_total_amount <=> (float) $a->rank_total_amount),
                    'weight' => ((float) $b->rank_total_weight <=> (float) $a->rank_total_weight)
                        ?: ((float) $b->rank_total_amount <=> (float) $a->rank_total_amount),
                    default => ((float) $b->rank_total_amount <=> (float) $a->rank_total_amount)
                        ?: ((int) $b->rank_orders_count <=> (int) $a->rank_orders_count),
                };

                return $cmp;
            })
            ->values();

        return $limit !== null ? $customers->take($limit)->values() : $customers;
    }
}
