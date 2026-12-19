<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;

class TypeProcurement extends Model
{
    use SoftDeletes;

    protected $fillable = [
        'procurement_code',
        'procurement_description',
        'status',
        'min_amount',
        'max_amount',
        'min_quotations',
    ];

    protected $casts = [
        // procurement_code is alphanumeric (e.g., TP01)
        'procurement_code' => 'string',
        'status' => 'integer',
        'min_amount' => 'decimal:2',
        'max_amount' => 'decimal:2',
        'min_quotations' => 'integer',
    ];
}
