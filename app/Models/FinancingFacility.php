<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

class FinancingFacility extends Model
{
    protected $fillable = [
        'name',
        'plafon_total',
        'remaining_principal',
        'monthly_principal',
        'stage1_principal',
        'stage2_principal_each',
        'interest_rate',
    ];

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'plafon_total' => 'decimal:2',
            'remaining_principal' => 'decimal:2',
            'monthly_principal' => 'decimal:2',
            'stage1_principal' => 'decimal:2',
            'stage2_principal_each' => 'decimal:2',
            'interest_rate' => 'decimal:2',
        ];
    }

    /**
     * @return HasMany<KiScheduleRow, $this>
     */
    public function scheduleRows(): HasMany
    {
        return $this->hasMany(KiScheduleRow::class);
    }
}
