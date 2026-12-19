<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class ApprovalDelegation extends Model
{
    protected $table = 'approval_delegations';

    protected $fillable = [
        'delegator_id',
        'delegate_id',
        'starts_at',
        'ends_at',
        'reason',
        'is_active',
        'revoked_at',
    ];

    protected $casts = [
        'starts_at' => 'date',
        'ends_at' => 'date',
        'is_active' => 'boolean',
        'revoked_at' => 'datetime',
    ];

    public function delegator(): BelongsTo
    {
        return $this->belongsTo(User::class, 'delegator_id');
    }

    public function delegate(): BelongsTo
    {
        return $this->belongsTo(User::class, 'delegate_id');
    }

    /** Delegations in force today. */
    public function scopeCurrent($query)
    {
        $today = now()->toDateString();

        return $query->where('is_active', true)
            ->whereNull('revoked_at')
            ->where('starts_at', '<=', $today)
            ->where('ends_at', '>=', $today);
    }
}
