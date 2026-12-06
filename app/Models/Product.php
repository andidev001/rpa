<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Product extends Model
{
    protected $fillable = ['code', 'name', 'category', 'unit', 'default_price', 'description'];

    public function stocks(): HasMany
    {
        return $this->hasMany(Stock::class);
    }

    public function getCategoryLabelAttribute(): string
    {
        return match ($this->category) {
            'karkas' => 'Karkas Utuh',
            'potongan' => 'Potongan Daging',
            'jeroan' => 'Jeroan',
            'kepala_kaki' => 'Kepala & Kaki',
            'sampingan' => 'Produk Sampingan',
            default => ucfirst($this->category),
        };
    }
}
