<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class SupplierScore extends Model
{
    protected $table = 'supplier_scores';

    protected $fillable = [
        'ai_model_run_id',
        'vendor_id',
        'period_start',
        'period_end',
        'on_time_delivery_rate',
        'discrepancy_rate',
        'price_competitiveness',
        'overall_score',
        'details',
    ];

    protected $casts = [
        'period_start' => 'date',
        'period_end' => 'date',
        'on_time_delivery_rate' => 'decimal:2',
        'discrepancy_rate' => 'decimal:2',
        'price_competitiveness' => 'decimal:2',
        'overall_score' => 'decimal:2',
        'details' => 'array',
    ];

    public function modelRun(): BelongsTo
    {
        return $this->belongsTo(AiModelRun::class, 'ai_model_run_id');
    }

    public function vendor(): BelongsTo
    {
        return $this->belongsTo(Vendor::class);
    }
}
