<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasOne;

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

    public function cleaningProcessing(): HasOne
    {
        return $this->hasOne(CleaningProcessing::class, 'slaughter_process_id');
    }

    public function productionWeighing(): HasOne
    {
        return $this->hasOne(ProductionWeighing::class, 'slaughter_process_id');
    }

    /**
     * Estimasi berat hidup proporsional (kg) khusus untuk sesi pemotongan ini.
     */
    public function getProportionalLiveWeightKgAttribute(): float
    {
        $purchase = $this->purchase;
        if (!$purchase) {
            return 0.0;
        }
        $totalHealthy = (int) ($purchase->weighingInspection->healthy_bird_count ?? $purchase->bird_count);
        $baseWeight = (float) ($purchase->weighingInspection->reweighed_kg ?? $purchase->total_weight_kg);

        if ($totalHealthy <= 0) {
            return $baseWeight;
        }

        return round($baseWeight * ($this->slaughtered_count / $totalHealthy), 2);
    }
}
