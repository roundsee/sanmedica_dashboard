<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class PnlSubItem extends Model
{
    protected $fillable = [
        'pnl_sub_category_id',
        'item_date',
        'description',
        'amount',
        'sort_order',
    ];

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'item_date' => 'date',
            'amount' => 'decimal:2',
            'sort_order' => 'integer',
        ];
    }

    /**
     * @return BelongsTo<PnlSubCategory, $this>
     */
    public function category(): BelongsTo
    {
        return $this->belongsTo(PnlSubCategory::class, 'pnl_sub_category_id');
    }
}
