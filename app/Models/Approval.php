<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\MorphTo;

class Approval extends Model
{
    protected $table = 'approvals';

    protected $fillable = [
        'approvable_type',
        'approvable_id',
        'approval_level',
        'sequence',
        'approval_matrix_id',
        'approver_id',
        'acted_by',
        'delegation_id',
        'decision',
        'remarks',
        'decided_at',
    ];

    protected $casts = [
        'sequence' => 'integer',
        'decided_at' => 'datetime',
    ];

    public function approvable(): MorphTo
    {
        return $this->morphTo();
    }

    public function matrix(): BelongsTo
    {
        return $this->belongsTo(ApprovalMatrix::class, 'approval_matrix_id');
    }

    public function approver(): BelongsTo
    {
        return $this->belongsTo(User::class, 'approver_id');
    }

    public function actor(): BelongsTo
    {
        return $this->belongsTo(User::class, 'acted_by');
    }

    public function delegation(): BelongsTo
    {
        return $this->belongsTo(ApprovalDelegation::class, 'delegation_id');
    }

    public function scopePending($query)
    {
        return $query->where('decision', 'Pending');
    }
}
