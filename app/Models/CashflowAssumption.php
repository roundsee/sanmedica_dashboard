<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class CashflowAssumption extends Model
{
    protected $fillable = [
        'in_ops',
        'variable_pbf',
        'variable_cogs',
        'fixed_opex',
        'fixed_tax',
        'ki_principal',
        'ki_interest_flat',
        'ki_total_flat',
        'discretionary_capex',
        'discretionary_ssm',
    ];

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'in_ops' => 'decimal:2',
            'variable_pbf' => 'decimal:2',
            'variable_cogs' => 'decimal:2',
            'fixed_opex' => 'decimal:2',
            'fixed_tax' => 'decimal:2',
            'ki_principal' => 'decimal:2',
            'ki_interest_flat' => 'decimal:2',
            'ki_total_flat' => 'decimal:2',
            'discretionary_capex' => 'decimal:2',
            'discretionary_ssm' => 'decimal:2',
        ];
    }
}
