<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\SoftDeletes;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\MorphMany;

class PurchaseOrder extends Model
{
    use HasFactory, SoftDeletes;

    protected $fillable = [
        'vendor_id',
        'order_number',
        'details',
        'attachment_path',
        'purchase_request_id',
        'tender_id',
        'tender_bid_id',
        'location_iso_code',
        'budget_id',
        'order_date',
        'expected_delivery_date',
        'delivery_address',
        'payment_terms',
        'subtotal',
        'tax_amount',
        'total_amount',
        'status',
        'requires_approval',
        'created_by',
        'approved_by',
        'approved_at',
        'issued_at',
        'acknowledged_at',
        'acknowledged_by',
        'confirmed_delivery_date',
        'supplier_remarks',
    ];

    protected $casts = [
        'created_at' => 'datetime',
        'updated_at' => 'datetime',
        'order_date' => 'date',
        'expected_delivery_date' => 'date',
        'confirmed_delivery_date' => 'date',
        'subtotal' => 'decimal:2',
        'tax_amount' => 'decimal:2',
        'total_amount' => 'decimal:2',
        'requires_approval' => 'boolean',
        'approved_at' => 'datetime',
        'issued_at' => 'datetime',
        'acknowledged_at' => 'datetime',
    ];

    public function vendor(): BelongsTo
    {
        return $this->belongsTo(Vendor::class);
    }

    public function purchaseRequest(): BelongsTo
    {
        return $this->belongsTo(PurchaseRequest::class);
    }

    public function tender(): BelongsTo
    {
        return $this->belongsTo(Tender::class);
    }

    public function tenderBid(): BelongsTo
    {
        return $this->belongsTo(TenderBid::class);
    }

    public function location(): BelongsTo
    {
        return $this->belongsTo(Location::class, 'location_iso_code', 'location_iso_code');
    }

    public function budget(): BelongsTo
    {
        return $this->belongsTo(Budget::class);
    }

    public function items(): HasMany
    {
        return $this->hasMany(PurchaseOrderItem::class);
    }

    public function deliveryOrders(): HasMany
    {
        return $this->hasMany(DeliveryOrder::class);
    }

    public function invoices(): HasMany
    {
        return $this->hasMany(Invoice::class);
    }

    public function approvals(): MorphMany
    {
        return $this->morphMany(Approval::class, 'approvable')->orderBy('sequence');
    }

    public function creator(): BelongsTo
    {
        return $this->belongsTo(User::class, 'created_by');
    }
}
