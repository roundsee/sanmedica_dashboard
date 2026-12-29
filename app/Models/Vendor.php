<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Vendor extends Model
{
    protected $fillable = [
        'name',
        'invoice_count',
        'current_amount',
        'days_30',
        'days_60',
        'days_90',
        'days_over_90',
        'total_amount',
        'is_aggregate',
        'sort_order',
    ];

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'invoice_count' => 'integer',
            'current_amount' => 'decimal:2',
            'days_30' => 'decimal:2',
            'days_60' => 'decimal:2',
            'days_90' => 'decimal:2',
            'days_over_90' => 'decimal:2',
            'total_amount' => 'decimal:2',
            'is_aggregate' => 'boolean',
            'sort_order' => 'integer',
        ];
    }

    /**
     * @return HasMany<PayableInvoice, $this>
     */
    public function invoices(): HasMany
    {
        return $this->hasMany(PayableInvoice::class);
    }
}
