<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class ProductionOutput extends Model
{
    protected $fillable = [
        'production_weighing_id',
        'product_id',
        'storage_location_id',
        'weight_kg',
        'notes',
    ];

    public function productionWeighing(): BelongsTo
    {
        return $this->belongsTo(ProductionWeighing::class);
    }

    public function product(): BelongsTo
    {
        return $this->belongsTo(Product::class);
    }

    public function storageLocation(): BelongsTo
    {
        return $this->belongsTo(StorageLocation::class);
    }
}
