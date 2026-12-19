<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\SoftDeletes;
use Illuminate\Database\Eloquent\Relations\HasMany;

class DeliveryOrder extends Model
{
    use HasFactory, SoftDeletes;

    protected $fillable = [
        'purchase_order_id',
        'do_number',
        'delivery_date',
        'file_path',
        'is_received',
        'notes',
        'grn_number',
        'status',
        'received_by',
        'received_at',
    ];

    protected $casts = [
        'delivery_date' => 'date',
        'is_received' => 'boolean',
        'received_at' => 'datetime',
    ];

    public function purchaseOrder(): BelongsTo
    {
        // Assuming your PurchaseOrder model is named PurchaseOrder
        return $this->belongsTo(PurchaseOrder::class);
    }

    public function items(): HasMany
    {
        return $this->hasMany(DeliveryOrderItem::class);
    }

    public function discrepancies(): HasMany
    {
        return $this->hasMany(DeliveryDiscrepancy::class);
    }

    public function receiver(): BelongsTo
    {
        return $this->belongsTo(User::class, 'received_by');
    }
}
