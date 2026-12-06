<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class SlaughterProcess extends Model
{
    protected $fillable = [
        'live_bird_purchase_id',
        'slaughter_date',
        'slaughtered_count',
        'failed_count',
        'slaughterer_name',
        'halal_verified',
        'estimated_yield_kg',
        'notes',
    ];

    protected $casts = [
        'slaughter_date' => 'datetime',
        'halal_verified' => 'boolean',
    ];

    public function purchase(): BelongsTo
    {
        return $this->belongsTo(LiveBirdPurchase::class, 'live_bird_purchase_id');
    }
}
