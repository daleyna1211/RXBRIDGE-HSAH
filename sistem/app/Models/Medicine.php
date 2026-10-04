<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

#[Fillable(['name', 'department', 'monthly_cost', 'patient_limit', 'active'])]
class Medicine extends Model
{
    protected function casts(): array
    {
        return [
            'monthly_cost' => 'decimal:2',
            'patient_limit' => 'integer',
            'active' => 'boolean',
        ];
    }

    public function applications(): HasMany
    {
        return $this->hasMany(Application::class);
    }

    public function quotas(): HasMany
    {
        return $this->hasMany(MedicineQuota::class);
    }
}
