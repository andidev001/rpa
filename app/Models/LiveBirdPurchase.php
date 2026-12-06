<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasOne;

class LiveBirdPurchase extends Model
{
    protected $fillable = [
        'batch_code',
        'purchase_date',
        'supplier_id',
        'bird_count',
        'total_weight_kg',
        'price_per_kg',
        'total_cost',
        'chicken_condition',
        'doa_count',
        'status',
        'notes',
    ];

    protected $casts = [
        'purchase_date' => 'date',
    ];

    public function supplier(): BelongsTo
    {
        return $this->belongsTo(Supplier::class);
    }

    public function weighingInspection(): HasOne
    {
        return $this->hasOne(WeighingInspection::class);
    }

    public function slaughterProcess(): HasOne
    {
        return $this->hasOne(SlaughterProcess::class);
    }

    public function cleaningProcessing(): HasOne
    {
        return $this->hasOne(CleaningProcessing::class);
    }

    public function productionWeighing(): HasOne
    {
        return $this->hasOne(ProductionWeighing::class);
    }

    public function getStatusLabelAttribute(): string
    {
        return match ($this->status) {
            'diterima' => '1. Diterima',
            'diperiksa' => '2. Diperiksa',
            'dipotong' => '3. Dipotong',
            'diolah' => '4. Diolah',
            'selesai_produksi' => '5. Masuk Stok',
            default => ucfirst($this->status),
        };
    }

    public function getAvgBirdWeightAttribute(): float
    {
        return $this->bird_count > 0 ? round($this->total_weight_kg / $this->bird_count, 2) : 0;
    }
}
