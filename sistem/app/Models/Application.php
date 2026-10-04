<?php

namespace App\Models;

use App\Enums\ApplicationStatus;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;

#[Fillable([
    'applicant_id', 'medicine_id', 'patient_name', 'patient_identifier', 'ward',
    'patient_age', 'diagnosis', 'patient_phone', 'needed_at', 'is_retiree',
    'retiree_card_path', 'duration', 'justification', 'supply_notes',
    'monthly_cost', 'annual_cost', 'dis_comment', 'kpf_comment',
    'director_comment', 'status', 'submitted_at', 'specialist_attested',
    'department_head_attested',
])]
class Application extends Model
{
    protected function casts(): array
    {
        return [
            'status' => ApplicationStatus::class,
            'needed_at' => 'date',
            'submitted_at' => 'datetime',
            'is_retiree' => 'boolean',
            'specialist_attested' => 'boolean',
            'department_head_attested' => 'boolean',
            'monthly_cost' => 'decimal:2',
            'annual_cost' => 'decimal:2',
        ];
    }

    public function applicant(): BelongsTo
    {
        return $this->belongsTo(User::class, 'applicant_id');
    }

    public function medicine(): BelongsTo
    {
        return $this->belongsTo(Medicine::class);
    }

    public function events(): HasMany
    {
        return $this->hasMany(ApplicationEvent::class)->orderBy('created_at');
    }

    public function purchaseOrder(): HasOne
    {
        return $this->hasOne(PurchaseOrder::class);
    }

    public function dispensation(): HasOne
    {
        return $this->hasOne(Dispensation::class);
    }
}
