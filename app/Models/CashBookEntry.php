<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class CashBookEntry extends Model
{
    protected $fillable = [
        'entry_date',
        'reference_no',
        'type',
        'category',
        'method',
        'description',
        'amount',
        'notes',
        'created_by',
    ];

    protected $casts = [
        'entry_date' => 'date',
    ];

    public function getCategoryLabelAttribute(): string
    {
        return match ($this->category) {
            'modal' => 'Modal Awal / Setoran',
            'prive' => 'Prive / Tarik Pemilik',
            'pinjaman' => 'Pinjaman / Cicilan',
            'pendapatan_lain' => 'Pemasukan Lain-lain',
            'operasional_lain' => 'Pengeluaran Lain-lain',
            default => 'Kas Umum Lainnya',
        };
    }
}
