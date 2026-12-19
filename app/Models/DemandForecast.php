<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class DemandForecast extends Model
{
    protected $table = 'demand_forecasts';

    protected $fillable = [
        'ai_model_run_id',
        'location_iso_code',
        'vot_id',
        'item_category_id',
        'period_start',
        'period_end',
        'predicted_amount',
        'lower_bound',
        'upper_bound',
        'actual_amount',
    ];

    protected $casts = [
        'period_start' => 'date',
        'period_end' => 'date',
        'predicted_amount' => 'decimal:2',
        'lower_bound' => 'decimal:2',
        'upper_bound' => 'decimal:2',
        'actual_amount' => 'decimal:2',
    ];

    public function modelRun(): BelongsTo
    {
        return $this->belongsTo(AiModelRun::class, 'ai_model_run_id');
    }

    public function location(): BelongsTo
    {
        return $this->belongsTo(Location::class, 'location_iso_code', 'location_iso_code');
    }

    public function vot(): BelongsTo
    {
        return $this->belongsTo(Vot::class);
    }

    public function itemCategory(): BelongsTo
    {
        return $this->belongsTo(ItemCategory::class);
    }
}
