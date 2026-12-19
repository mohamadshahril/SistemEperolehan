<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\SoftDeletes;

class Invoice extends Model
{
    use SoftDeletes;

    protected $table = 'invoices';

    protected $fillable = [
        'vendor_id',
        'purchase_order_id',
        'invoice_number',
        'invoice_date',
        'due_date',
        'subtotal',
        'tax_amount',
        'total_amount',
        'file_name',
        'file_path',
        'ocr_status',
        'ocr_data',
        'ocr_confidence',
        'match_status',
        'match_details',
        'matched_by',
        'matched_at',
        'anomaly_flag',
        'status',
        'submitted_by',
        'received_at',
        'remarks',
    ];

    protected $casts = [
        'invoice_date' => 'date',
        'due_date' => 'date',
        'subtotal' => 'decimal:2',
        'tax_amount' => 'decimal:2',
        'total_amount' => 'decimal:2',
        'ocr_data' => 'array',
        'ocr_confidence' => 'decimal:2',
        'match_details' => 'array',
        'matched_at' => 'datetime',
        'anomaly_flag' => 'boolean',
        'received_at' => 'datetime',
    ];

    public function vendor(): BelongsTo
    {
        return $this->belongsTo(Vendor::class);
    }

    public function purchaseOrder(): BelongsTo
    {
        return $this->belongsTo(PurchaseOrder::class);
    }

    public function items(): HasMany
    {
        return $this->hasMany(InvoiceItem::class);
    }

    public function payments(): HasMany
    {
        return $this->hasMany(Payment::class);
    }

    public function matcher(): BelongsTo
    {
        return $this->belongsTo(User::class, 'matched_by');
    }

    public function submitter(): BelongsTo
    {
        return $this->belongsTo(User::class, 'submitted_by');
    }

    public function paidAmount(): float
    {
        return (float) $this->payments()->where('status', 'Paid')->sum('amount');
    }

    public function outstandingAmount(): float
    {
        return max(0, (float) $this->total_amount - $this->paidAmount());
    }
}
