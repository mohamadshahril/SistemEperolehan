<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\SoftDeletes;

class Item extends Model
{
    use SoftDeletes;

    protected $table = 'items';

    protected $fillable = [
        'item_code',
        'name',
        'description',
        'item_category_id',
        'unit_code',
        'last_unit_price',
        'status',
    ];

    protected $casts = [
        'last_unit_price' => 'decimal:2',
        'status' => 'integer',
    ];

    public function category(): BelongsTo
    {
        return $this->belongsTo(ItemCategory::class, 'item_category_id');
    }

    public function unit(): BelongsTo
    {
        return $this->belongsTo(ItemUnit::class, 'unit_code', 'unit_code');
    }

    public function purchaseItems(): HasMany
    {
        return $this->hasMany(PurchaseItem::class);
    }

    public function priceAnomalies(): HasMany
    {
        return $this->hasMany(PriceAnomaly::class);
    }
}
