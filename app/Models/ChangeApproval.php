<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class ChangeApproval extends Model
{
    protected $fillable = [
        'module_label',
        'action_type',
        'http_method',
        'target_url',
        'route_name',
        'record_label',
        'old_data',
        'new_data',
        'requested_by',
        'requested_by_name',
        'requested_by_role',
        'status',
        'reviewed_by',
        'reviewed_by_name',
        'reviewed_at',
        'review_note',
    ];

    protected $casts = [
        'old_data' => 'array',
        'new_data' => 'array',
        'reviewed_at' => 'datetime',
    ];

    public function requester(): BelongsTo
    {
        return $this->belongsTo(User::class, 'requested_by');
    }

    public function reviewer(): BelongsTo
    {
        return $this->belongsTo(User::class, 'reviewed_by');
    }

    public function getActionLabelAttribute(): string
    {
        return $this->action_type === 'delete' ? 'Hapus Data' : 'Edit / Ubah Data';
    }
}
