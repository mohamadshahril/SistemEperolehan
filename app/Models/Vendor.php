<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\SoftDeletes;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class Vendor extends Model
{
    use HasFactory, SoftDeletes;

    protected $fillable = [
        'name',
        'email',
        'phone',
        'address', // Deprecated - kept for backward compatibility
        'address_line1',
        'address_line2',
        'city',
        'state',
        'postcode',
        'country',
        'registration_no',
        'tax_registration_no',
        'vendor_category',
        'contact_person',
        'website',
        'bank_name',
        'bank_account_no',
        'bank_account_name',
        'user_id',
        'status',
        'verified_by',
        'verified_at',
        'rejection_reason',
    ];

    // Bank account number is encrypted at rest and never sent to the browser by default
    protected $hidden = [
        'bank_account_no',
    ];

    protected $casts = [
        'created_at' => 'datetime',
        'updated_at' => 'datetime',
        'bank_account_no' => 'encrypted',
        'verified_at' => 'datetime',
    ];

    public function purchaseOrders(): HasMany
    {
        return $this->hasMany(PurchaseOrder::class);
    }

    /**
     * Get all tender bids submitted by this vendor
     */
    public function tenderBids(): HasMany
    {
        return $this->hasMany(TenderBid::class);
    }

    /**
     * Get formatted full address
     */
    public function getFullAddressAttribute(): string
    {
        $parts = array_filter([
            $this->address_line1,
            $this->address_line2,
            $this->city,
            $this->state,
            $this->postcode,
            $this->getCountryName(),
        ]);

        return implode(', ', $parts);
    }

    /**
     * Get country name from ISO code
     */
    public function getCountryName(): ?string
    {
        if (!$this->country) {
            return null;
        }

        $countries = [
            'MY' => 'Malaysia',
            'SG' => 'Singapore',
            'ID' => 'Indonesia',
            'TH' => 'Thailand',
            'PH' => 'Philippines',
            'VN' => 'Vietnam',
            'BN' => 'Brunei',
            'KH' => 'Cambodia',
            'LA' => 'Laos',
            'MM' => 'Myanmar',
            'CN' => 'China',
            'US' => 'United States',
            'GB' => 'United Kingdom',
            'AU' => 'Australia',
            'JP' => 'Japan',
            'KR' => 'South Korea',
            'IN' => 'India',
        ];

        return $countries[$this->country] ?? $this->country;
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function documents(): HasMany
    {
        return $this->hasMany(VendorDocument::class);
    }

    public function invitations(): HasMany
    {
        return $this->hasMany(TenderInvitation::class);
    }

    public function invoices(): HasMany
    {
        return $this->hasMany(Invoice::class);
    }

    public function evaluations(): HasMany
    {
        return $this->hasMany(VendorEvaluation::class);
    }

    public function supplierScores(): HasMany
    {
        return $this->hasMany(SupplierScore::class);
    }

    public function verifier(): BelongsTo
    {
        return $this->belongsTo(User::class, 'verified_by');
    }

    public function scopeVerified($query)
    {
        return $query->where('status', 'Verified');
    }
}
