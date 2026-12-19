<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

class AiModelRun extends Model
{
    protected $table = 'ai_model_runs';

    protected $fillable = [
        'model_type',
        'model_name',
        'model_version',
        'parameters',
        'metrics',
        'status',
        'error_message',
        'started_at',
        'finished_at',
    ];

    protected $casts = [
        'parameters' => 'array',
        'metrics' => 'array',
        'started_at' => 'datetime',
        'finished_at' => 'datetime',
    ];

    public function demandForecasts(): HasMany
    {
        return $this->hasMany(DemandForecast::class);
    }

    public function priceAnomalies(): HasMany
    {
        return $this->hasMany(PriceAnomaly::class);
    }

    public function supplierScores(): HasMany
    {
        return $this->hasMany(SupplierScore::class);
    }

    public function supplierRecommendations(): HasMany
    {
        return $this->hasMany(SupplierRecommendation::class);
    }
}
