<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;

class SalesOrder extends Model
{
    protected $fillable = [
        'order_number',
        'order_date',
        'customer_id',
        'total_weight_kg',
        'subtotal',
        'discount',
        'total_amount',
        'payment_status',
        'paid_amount',
        'payment_method',
        'notes',
    ];

    protected $casts = [
        'order_date' => 'date',
    ];

    public function customer(): BelongsTo
    {
        return $this->belongsTo(Customer::class);
    }

    public function items(): HasMany
    {
        return $this->hasMany(SalesOrderItem::class);
    }

    public function delivery(): HasOne
    {
        return $this->hasOne(Delivery::class);
    }

    public function payments(): HasMany
    {
        return $this->hasMany(PaymentTransaction::class);
    }

    public function returns(): HasMany
    {
        return $this->hasMany(SalesReturn::class);
    }

    public function getRemainingAmountAttribute(): float
    {
        return max(0, (float) $this->total_amount - (float) $this->paid_amount);
    }

    /**
     * Ambil daftar pesanan yang belum bayar / DP dan sudah lewat minimal 1 hari setelah dikirim.
     * Otomatis hilang begitu status berubah menjadi lunas atau sisa tagihan = 0.
     */
    public static function overdueUnpaidAfterDelivery()
    {
        $cutoff = now()->subDay()->toDateString();

        return static::with(['customer', 'delivery'])
            ->whereIn('payment_status', ['belum_bayar', 'dp'])
            ->where(function ($q) use ($cutoff) {
                $q->whereHas('delivery', function ($dq) use ($cutoff) {
                    $dq->whereIn('status', ['dikirim', 'diterima'])
                        ->whereDate('delivery_date', '<=', $cutoff);
                })->orWhere(function ($oq) use ($cutoff) {
                    $oq->doesntHave('delivery')
                        ->whereDate('order_date', '<=', $cutoff);
                });
            })
            ->orderBy('order_date')
            ->get()
            ->filter(fn ($o) => $o->remaining_amount > 0)
            ->map(function ($o) {
                $sentDate = $o->delivery?->delivery_date ?? $o->order_date;
                $o->sent_date_label = $sentDate ? $sentDate->format('d M Y') : '-';
                $o->days_overdue = $sentDate ? max(1, (int) $sentDate->diffInDays(today())) : 1;

                return $o;
            })
            ->values();
    }
}
