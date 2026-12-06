<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class ReceiptLine extends Model
{
    protected $guarded = [];

    public function receipt(): BelongsTo
    {
        return $this->belongsTo(Receipt::class);
    }
}
