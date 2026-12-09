<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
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
        return $this->hasOne(SlaughterProcess::class)->latestOfMany();
    }

    public function slaughterProcesses(): HasMany
    {
        return $this->hasMany(SlaughterProcess::class);
    }

    public function cleaningProcessing(): HasOne
    {
        return $this->hasOne(CleaningProcessing::class)->latestOfMany();
    }

    public function cleaningProcessings(): HasMany
    {
        return $this->hasMany(CleaningProcessing::class);
    }

    public function productionWeighing(): HasOne
    {
        return $this->hasOne(ProductionWeighing::class)->latestOfMany();
    }

    public function productionWeighings(): HasMany
    {
        return $this->hasMany(ProductionWeighing::class);
    }

    public function getTotalSlaughteredAttribute(): int
    {
        if ($this->relationLoaded('slaughterProcesses')) {
            return (int) $this->slaughterProcesses->sum('slaughtered_count');
        }

        return (int) $this->slaughterProcesses()->sum('slaughtered_count');
    }

    public function getRemainingLiveBirdsAttribute(): int
    {
        $healthy = (int) ($this->weighingInspection->healthy_bird_count ?? $this->bird_count);

        return max(0, $healthy - $this->total_slaughtered);
    }

    /**
     * Sinkronisasi status batch berdasarkan sisa ayam hidup dan progres seluruh sesi pemotongan.
     */
    public function syncProductionStatus(): void
    {
        $this->load(['weighingInspection', 'slaughterProcesses.cleaningProcessing', 'slaughterProcesses.productionWeighing']);

        if (!$this->weighingInspection) {
            $this->update(['status' => 'diterima']);
            return;
        }

        if ($this->slaughterProcesses->isEmpty()) {
            $this->update(['status' => 'diperiksa']);
            return;
        }

        $remaining = $this->remaining_live_birds;
        $allWeighed = $this->slaughterProcesses->every(fn ($s) => $s->productionWeighing !== null);
        $hasUnweighedCleaning = $this->slaughterProcesses->contains(fn ($s) => $s->cleaningProcessing !== null && $s->productionWeighing === null);

        if ($remaining === 0 && $allWeighed) {
            $this->update(['status' => 'selesai_produksi']);
        } elseif ($hasUnweighedCleaning) {
            $this->update(['status' => 'diolah']);
        } else {
            $this->update(['status' => 'dipotong']);
        }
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
