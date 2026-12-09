<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class CleaningProcessing extends Model
{
    protected $fillable = [
        'live_bird_purchase_id',
        'slaughter_process_id',
        'processed_at',
        'feather_plucking_done',
        'evisceration_done',
        'washing_done',
        'cutting_separation_done',
        'water_temp_c',
        'hygiene_grade',
        'operator_name',
        'notes',
    ];

    protected $casts = [
        'processed_at' => 'datetime',
        'feather_plucking_done' => 'boolean',
        'evisceration_done' => 'boolean',
        'washing_done' => 'boolean',
        'cutting_separation_done' => 'boolean',
    ];

    public function purchase(): BelongsTo
    {
        return $this->belongsTo(LiveBirdPurchase::class, 'live_bird_purchase_id');
    }

    public function slaughterProcess(): BelongsTo
    {
        return $this->belongsTo(SlaughterProcess::class, 'slaughter_process_id');
    }
}
