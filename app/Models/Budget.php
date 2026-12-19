<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\SoftDeletes;

class Budget extends Model
{
    use SoftDeletes;

    protected $table = 'budgets';

    protected $fillable = [
        'location_iso_code',
        'vot_id',
        'financial_year',
        'allocated_amount',
        'alert_threshold_percent',
        'status',
        'notes',
        'allocated_by',
        'approved_by',
        'approved_at',
    ];

    protected $casts = [
        'financial_year' => 'integer',
        'allocated_amount' => 'decimal:2',
        'alert_threshold_percent' => 'decimal:2',
        'approved_at' => 'datetime',
    ];

    public function location(): BelongsTo
    {
        return $this->belongsTo(Location::class, 'location_iso_code', 'location_iso_code');
    }

    public function vot(): BelongsTo
    {
        return $this->belongsTo(Vot::class);
    }

    public function transactions(): HasMany
    {
        return $this->hasMany(BudgetTransaction::class);
    }

    public function purchaseRequests(): HasMany
    {
        return $this->hasMany(PurchaseRequest::class);
    }

    public function allocatedBy(): BelongsTo
    {
        return $this->belongsTo(User::class, 'allocated_by');
    }

    public function approvedBy(): BelongsTo
    {
        return $this->belongsTo(User::class, 'approved_by');
    }

    /** Sum of every ledger movement (allocation, adjustment, commitment, release, expenditure). */
    public function availableBalance(): float
    {
        return (float) $this->transactions()->sum('amount');
    }

    /** Committed plus spent amounts, as a positive number. */
    public function usedAmount(): float
    {
        return (float) -$this->transactions()
            ->whereIn('transaction_type', ['Commitment', 'Commitment Release', 'Expenditure'])
            ->sum('amount');
    }

    public function utilisationPercent(): float
    {
        $allocated = (float) $this->allocated_amount;

        return $allocated > 0 ? round($this->usedAmount() / $allocated * 100, 2) : 0.0;
    }
}
