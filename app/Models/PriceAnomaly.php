<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\MorphTo;

class PriceAnomaly extends Model
{
    protected $table = 'price_anomalies';

    protected $fillable = [
        'ai_model_run_id',
        'subject_type',
        'subject_id',
        'item_id',
        'observed_price',
        'expected_price',
        'anomaly_score',
        'is_anomaly',
        'review_status',
        'reviewed_by',
        'reviewed_at',
        'review_remarks',
    ];

    protected $casts = [
        'observed_price' => 'decimal:2',
        'expected_price' => 'decimal:2',
        'anomaly_score' => 'decimal:5',
        'is_anomaly' => 'boolean',
        'reviewed_at' => 'datetime',
    ];

    public function modelRun(): BelongsTo
    {
        return $this->belongsTo(AiModelRun::class, 'ai_model_run_id');
    }

    public function subject(): MorphTo
    {
        return $this->morphTo();
    }

    public function item(): BelongsTo
    {
        return $this->belongsTo(Item::class);
    }

    public function reviewer(): BelongsTo
    {
        return $this->belongsTo(User::class, 'reviewed_by');
    }
}
