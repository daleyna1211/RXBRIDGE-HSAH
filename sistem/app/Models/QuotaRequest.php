<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

#[Fillable([
    'medicine_id', 'requester_id', 'reviewer_id', 'department',
    'requested_quantity', 'reason', 'review_comment', 'status', 'reviewed_at', 'requester_attested',
])]
class QuotaRequest extends Model
{
    protected function casts(): array
    {
        return [
            'requested_quantity' => 'integer',
            'reviewed_at' => 'datetime',
            'requester_attested' => 'boolean',
        ];
    }

    public function medicine(): BelongsTo
    {
        return $this->belongsTo(Medicine::class);
    }

    public function requester(): BelongsTo
    {
        return $this->belongsTo(User::class, 'requester_id');
    }

    public function reviewer(): BelongsTo
    {
        return $this->belongsTo(User::class, 'reviewer_id');
    }
}
