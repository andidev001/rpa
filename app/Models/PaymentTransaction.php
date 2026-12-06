<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class PaymentTransaction extends Model
{
    protected $fillable = [
        'sales_order_id',
        'payment_date',
        'amount',
        'method',
        'reference_no',
        'received_by',
        'notes',
    ];

    protected $casts = [
        'payment_date' => 'date',
    ];

    public function salesOrder(): BelongsTo
    {
        return $this->belongsTo(SalesOrder::class);
    }
}
