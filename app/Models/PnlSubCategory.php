<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

class PnlSubCategory extends Model
{
    public const TYPE_COGS = 'cogs';

    public const TYPE_OPEX = 'opex';

    protected $fillable = [
        'type',
        'name',
        'sep_amount',
        'okt_amount',
        'nov_amount',
        'sort_order',
    ];

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'sep_amount' => 'decimal:2',
            'okt_amount' => 'decimal:2',
            'nov_amount' => 'decimal:2',
            'sort_order' => 'integer',
        ];
    }

    /**
     * @return HasMany<PnlSubItem, $this>
     */
    public function items(): HasMany
    {
        return $this->hasMany(PnlSubItem::class);
    }
}
