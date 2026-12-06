<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class WeighingInspection extends Model
{
    protected $fillable = [
        'live_bird_purchase_id',
        'inspected_at',
        'initial_weight_kg',
        'reweighed_kg',
        'shrinkage_kg',
        'shrinkage_percent',
        'healthy_bird_count',
        'rejected_bird_count',
        'health_status',
        'inspector_name',
        'notes',
    ];

    protected $casts = [
        'inspected_at' => 'datetime',
    ];

    public function purchase(): BelongsTo
    {
        return $this->belongsTo(LiveBirdPurchase::class, 'live_bird_purchase_id');
    }
}
