<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class DeliveryDiscrepancy extends Model
{
    protected $table = 'delivery_discrepancies';

    protected $fillable = [
        'delivery_order_id',
        'delivery_order_item_id',
        'discrepancy_type',
        'quantity',
        'description',
        'evidence_path',
        'resolution',
        'status',
        'reported_by',
        'resolved_by',
        'resolved_at',
    ];

    protected $casts = [
        'quantity' => 'decimal:2',
        'resolved_at' => 'datetime',
    ];

    public function deliveryOrder(): BelongsTo
    {
        return $this->belongsTo(DeliveryOrder::class);
    }

    public function deliveryOrderItem(): BelongsTo
    {
        return $this->belongsTo(DeliveryOrderItem::class);
    }

    public function reporter(): BelongsTo
    {
        return $this->belongsTo(User::class, 'reported_by');
    }

    public function resolver(): BelongsTo
    {
        return $this->belongsTo(User::class, 'resolved_by');
    }
}
