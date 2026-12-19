<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class ApprovalMatrix extends Model
{
    protected $table = 'approval_matrices';

    protected $fillable = [
        'document_type',
        'approval_level',
        'sequence',
        'min_amount',
        'max_amount',
        'approver_role_id',
        'type_procurement_id',
        'version',
        'effective_from',
        'effective_to',
        'is_active',
        'created_by',
    ];

    protected $casts = [
        'min_amount' => 'decimal:2',
        'max_amount' => 'decimal:2',
        'sequence' => 'integer',
        'version' => 'integer',
        'effective_from' => 'date',
        'effective_to' => 'date',
        'is_active' => 'boolean',
    ];

    public function approverRole(): BelongsTo
    {
        return $this->belongsTo(Role::class, 'approver_role_id');
    }

    public function typeProcurement(): BelongsTo
    {
        return $this->belongsTo(TypeProcurement::class);
    }

    public function creator(): BelongsTo
    {
        return $this->belongsTo(User::class, 'created_by');
    }

    /**
     * Active rules that apply to a document of this amount, in approval order.
     * Each level is required when the amount is above its min_amount.
     */
    public static function stepsFor(string $documentType, float $amount, ?int $typeProcurementId = null)
    {
        $today = now()->toDateString();

        return static::query()
            ->where('document_type', $documentType)
            ->where('is_active', true)
            ->where('effective_from', '<=', $today)
            ->where(fn ($q) => $q->whereNull('effective_to')->orWhere('effective_to', '>=', $today))
            ->where('min_amount', '<', $amount)
            ->where(fn ($q) => $q->whereNull('type_procurement_id')->orWhere('type_procurement_id', $typeProcurementId))
            ->orderBy('sequence')
            ->get();
    }
}
