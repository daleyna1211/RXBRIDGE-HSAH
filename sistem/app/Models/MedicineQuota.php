<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

#[Fillable(['medicine_id', 'department', 'total_quantity', 'used_quantity'])]
class MedicineQuota extends Model
{
    public function medicine(): BelongsTo
    {
        return $this->belongsTo(Medicine::class);
    }
}
