<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class KiScheduleRow extends Model
{
    protected $fillable = [
        'financing_facility_id',
        'sort_order',
        'month_label',
        'short_label',
        'days',
        'pokok',
        'bunga_exact',
        'bunga_flat',
        'bunga_t1',
        'bunga_t2_each',
        'sisa_pokok',
    ];

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'sort_order' => 'integer',
            'days' => 'integer',
            'pokok' => 'decimal:2',
            'bunga_exact' => 'decimal:2',
            'bunga_flat' => 'decimal:2',
            'bunga_t1' => 'decimal:2',
            'bunga_t2_each' => 'decimal:2',
            'sisa_pokok' => 'decimal:2',
        ];
    }

    /**
     * @return BelongsTo<FinancingFacility, $this>
     */
    public function financingFacility(): BelongsTo
    {
        return $this->belongsTo(FinancingFacility::class);
    }
}
