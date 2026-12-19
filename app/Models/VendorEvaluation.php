<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class VendorEvaluation extends Model
{
    protected $table = 'vendor_evaluations';

    protected $fillable = [
        'vendor_id',
        'purchase_order_id',
        'supplier_score_id',
        'period_start',
        'period_end',
        'delivery_score',
        'quality_score',
        'price_score',
        'service_score',
        'overall_score',
        'flagged_for_review',
        'remarks',
        'evaluated_by',
    ];

    protected $casts = [
        'period_start' => 'date',
        'period_end' => 'date',
        'delivery_score' => 'decimal:2',
        'quality_score' => 'decimal:2',
        'price_score' => 'decimal:2',
        'service_score' => 'decimal:2',
        'overall_score' => 'decimal:2',
        'flagged_for_review' => 'boolean',
    ];

    public function vendor(): BelongsTo
    {
        return $this->belongsTo(Vendor::class);
    }

    public function purchaseOrder(): BelongsTo
    {
        return $this->belongsTo(PurchaseOrder::class);
    }

    public function supplierScore(): BelongsTo
    {
        return $this->belongsTo(SupplierScore::class);
    }

    public function evaluator(): BelongsTo
    {
        return $this->belongsTo(User::class, 'evaluated_by');
    }
}
