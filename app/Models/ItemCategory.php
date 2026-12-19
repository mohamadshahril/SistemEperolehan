<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\SoftDeletes;

class ItemCategory extends Model
{
    use SoftDeletes;

    protected $table = 'item_categories';

    protected $fillable = [
        'category_code',
        'name',
        'parent_id',
        'default_vot_id',
        'status',
    ];

    protected $casts = [
        'status' => 'integer',
    ];

    public function parent(): BelongsTo
    {
        return $this->belongsTo(ItemCategory::class, 'parent_id');
    }

    public function children(): HasMany
    {
        return $this->hasMany(ItemCategory::class, 'parent_id');
    }

    public function defaultVot(): BelongsTo
    {
        return $this->belongsTo(Vot::class, 'default_vot_id');
    }

    public function items(): HasMany
    {
        return $this->hasMany(Item::class);
    }
}
