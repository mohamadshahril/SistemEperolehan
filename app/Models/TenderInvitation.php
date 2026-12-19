<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class TenderInvitation extends Model
{
    protected $table = 'tender_invitations';

    protected $fillable = [
        'tender_id',
        'vendor_id',
        'invited_by',
        'invited_at',
        'viewed_at',
    ];

    protected $casts = [
        'invited_at' => 'datetime',
        'viewed_at' => 'datetime',
    ];

    public function tender(): BelongsTo
    {
        return $this->belongsTo(Tender::class);
    }

    public function vendor(): BelongsTo
    {
        return $this->belongsTo(Vendor::class);
    }

    public function inviter(): BelongsTo
    {
        return $this->belongsTo(User::class, 'invited_by');
    }
}
