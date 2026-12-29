<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Customer extends Model
{
    protected $fillable = [
        'name',
        'invoice_count',
        'days_30',
        'days_60',
        'days_90',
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
            'days_30' => 'decimal:2',
            'days_60' => 'decimal:2',
            'days_90' => 'decimal:2',
            'total_amount' => 'decimal:2',
            'is_aggregate' => 'boolean',
            'sort_order' => 'integer',
        ];
    }

    /**
     * @return HasMany<ReceivableInvoice, $this>
     */
    public function invoices(): HasMany
    {
        return $this->hasMany(ReceivableInvoice::class);
    }
}
