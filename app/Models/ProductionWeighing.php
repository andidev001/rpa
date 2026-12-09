<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class ProductionWeighing extends Model
{
    protected $fillable = [
        'live_bird_purchase_id',
        'slaughter_process_id',
        'weighed_at',
        'total_output_kg',
        'yield_percent',
        'waste_weight_kg',
        'storage_location_id',
        'weighed_by',
        'notes',
    ];

    protected $casts = [
        'weighed_at' => 'datetime',
    ];

    public function purchase(): BelongsTo
    {
        return $this->belongsTo(LiveBirdPurchase::class, 'live_bird_purchase_id');
    }

    public function slaughterProcess(): BelongsTo
    {
        return $this->belongsTo(SlaughterProcess::class, 'slaughter_process_id');
    }

    public function storageLocation(): BelongsTo
    {
        return $this->belongsTo(StorageLocation::class);
    }

    public function outputs(): HasMany
    {
        return $this->hasMany(ProductionOutput::class);
    }
}
