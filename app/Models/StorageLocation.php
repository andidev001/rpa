<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

class StorageLocation extends Model
{
    protected $fillable = ['code', 'name', 'type', 'temperature_c', 'capacity_kg', 'notes'];

    public function stocks(): HasMany
    {
        return $this->hasMany(Stock::class);
    }

    public function getCurrentLoadKgAttribute(): float
    {
        return (float) $this->stocks()->sum('quantity_kg');
    }
}
