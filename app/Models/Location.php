<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;
use Illuminate\Database\Eloquent\Casts\Attribute;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Location extends Model
{
    use HasFactory, SoftDeletes;

    protected $fillable = [
        'location_iso_code',
        'location_name',
        'parent_iso_code',
        'status',
        'location_type',
        'address',
        'phone',
    ];

    protected $casts = [
        'status' => 'integer',
    ];

    /**
     * Automatically uppercase the ISO code when setting.
     */
    protected function locationIsoCode(): Attribute
    {
        return Attribute::make(
            set: fn ($value) => is_null($value) ? null : mb_strtoupper(trim($value))
        );
    }

    /**
     * Automatically uppercase the parent ISO code when setting.
     */
    protected function locationName(): Attribute
    {
        return Attribute::make(
            set: fn ($value) => is_null($value) ? null : mb_strtoupper(trim($value))
        );
    }

    /**
     * Automatically uppercase the parent ISO code when setting.
     */
    protected function parentIsoCode(): Attribute
    {
        return Attribute::make(
            set: fn ($value) => is_null($value) ? null : mb_strtoupper(trim($value))
        );
    }

    public function parent(): BelongsTo
    {
        return $this->belongsTo(Location::class, 'parent_iso_code', 'location_iso_code');
    }

    public function children(): HasMany
    {
        return $this->hasMany(Location::class, 'parent_iso_code', 'location_iso_code');
    }

    public function users(): HasMany
    {
        return $this->hasMany(User::class, 'location_iso_code', 'location_iso_code');
    }

    public function budgets(): HasMany
    {
        return $this->hasMany(Budget::class, 'location_iso_code', 'location_iso_code');
    }

    public function purchaseRequests(): HasMany
    {
        return $this->hasMany(PurchaseRequest::class, 'location_iso_code', 'location_iso_code');
    }

    public function scopeOfType($query, string $type)
    {
        return $query->where('location_type', $type);
    }
}
