<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class OperationalCost extends Model
{
    protected $fillable = [
        'cost_date',
        'category',
        'description',
        'amount',
        'live_bird_purchase_id',
    ];

    protected $casts = [
        'cost_date' => 'date',
    ];

    public function purchase(): BelongsTo
    {
        return $this->belongsTo(LiveBirdPurchase::class, 'live_bird_purchase_id');
    }

    public function getCategoryLabelAttribute(): string
    {
        return match ($this->category) {
            'tenaga_kerja' => 'Tenaga Kerja',
            'listrik_air' => 'Listrik & Air',
            'es_pendingin' => 'Es & Pendingin',
            'kemasan' => 'Kemasan & Plastik',
            'transportasi' => 'Transportasi & BBM',
            'perawatan' => 'Perawatan Alat',
            default => 'Lainnya',
        };
    }
}
