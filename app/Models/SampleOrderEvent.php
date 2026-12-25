<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

#[Fillable(['sample_order_id', 'user_id', 'status', 'note'])]
class SampleOrderEvent extends Model
{
    public function order(): BelongsTo
    {
        return $this->belongsTo(SampleOrder::class, 'sample_order_id');
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }
}
