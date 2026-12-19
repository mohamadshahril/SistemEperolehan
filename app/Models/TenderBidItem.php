<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\MorphMany;

class TenderBidItem extends Model
{
    protected $table = 'tender_bid_items';

    protected $fillable = [
        'tender_bid_id',
        'tender_item_id',
        'quantity',
        'unit_price',
        'total_price',
        'delivery_days',
        'remarks',
    ];

    protected $casts = [
        'quantity' => 'decimal:2',
        'unit_price' => 'decimal:2',
        'total_price' => 'decimal:2',
        'delivery_days' => 'integer',
    ];

    public function bid(): BelongsTo
    {
        return $this->belongsTo(TenderBid::class, 'tender_bid_id');
    }

    public function tenderItem(): BelongsTo
    {
        return $this->belongsTo(TenderItem::class);
    }

    public function priceAnomalies(): MorphMany
    {
        return $this->morphMany(PriceAnomaly::class, 'subject');
    }
}
