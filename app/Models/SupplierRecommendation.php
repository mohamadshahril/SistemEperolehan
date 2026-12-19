<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class SupplierRecommendation extends Model
{
    protected $table = 'supplier_recommendations';

    protected $fillable = [
        'ai_model_run_id',
        'tender_id',
        'vendor_id',
        'tender_bid_id',
        'rank',
        'score',
        'reasons',
    ];

    protected $casts = [
        'rank' => 'integer',
        'score' => 'decimal:2',
        'reasons' => 'array',
    ];

    public function modelRun(): BelongsTo
    {
        return $this->belongsTo(AiModelRun::class, 'ai_model_run_id');
    }

    public function tender(): BelongsTo
    {
        return $this->belongsTo(Tender::class);
    }

    public function vendor(): BelongsTo
    {
        return $this->belongsTo(Vendor::class);
    }

    public function bid(): BelongsTo
    {
        return $this->belongsTo(TenderBid::class, 'tender_bid_id');
    }
}
