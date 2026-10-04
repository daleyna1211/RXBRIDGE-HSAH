<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

#[Fillable([
    'application_id', 'dispensed_by', 'quantity', 'patient_verified',
    'medicine_verified', 'counselled', 'recipient', 'next_supply_at', 'dispensed_at',
])]
class Dispensation extends Model
{
    protected function casts(): array
    {
        return [
            'patient_verified' => 'boolean',
            'medicine_verified' => 'boolean',
            'counselled' => 'boolean',
            'next_supply_at' => 'date',
            'dispensed_at' => 'datetime',
        ];
    }

    public function application(): BelongsTo
    {
        return $this->belongsTo(Application::class);
    }

    public function dispenser(): BelongsTo
    {
        return $this->belongsTo(User::class, 'dispensed_by');
    }
}
