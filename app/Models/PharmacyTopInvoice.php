<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class PharmacyTopInvoice extends Model
{
    protected $fillable = [
        'invoice_date',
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
            'invoice_date' => 'date',
            'amount' => 'decimal:2',
            'sort_order' => 'integer',
        ];
    }
}
