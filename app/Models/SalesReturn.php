<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class SalesReturn extends Model
{
    protected $fillable = [
        'return_number',
        'return_date',
        'sales_order_id',
        'customer_id',
        'product_id',
        'storage_location_id',
        'weight_kg',
        'price_per_kg',
        'total_amount',
        'condition',
        'resolution',
        'refund_method',
        'reason',
        'notes',
        'created_by',
    ];

    protected $casts = [
        'return_date' => 'date',
    ];

    public function salesOrder(): BelongsTo
    {
        return $this->belongsTo(SalesOrder::class);
    }

    public function customer(): BelongsTo
    {
        return $this->belongsTo(Customer::class);
    }

    public function product(): BelongsTo
    {
        return $this->belongsTo(Product::class);
    }

    public function storageLocation(): BelongsTo
    {
        return $this->belongsTo(StorageLocation::class);
    }

    public function getConditionLabelAttribute(): string
    {
        return match ($this->condition) {
            'layak_jual' => 'Layak Jual (Kembali ke Stok)',
            'rusak' => 'Rusak / Afkir',
            default => ucfirst($this->condition),
        };
    }

    public function getResolutionLabelAttribute(): string
    {
        return match ($this->resolution) {
            'potong_tagihan' => 'Potong Tagihan / Piutang',
            'refund' => 'Refund Dana',
            'tukar_barang' => 'Tukar Barang Baru',
            default => ucfirst($this->resolution),
        };
    }
}
