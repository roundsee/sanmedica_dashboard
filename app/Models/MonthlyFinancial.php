<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class MonthlyFinancial extends Model
{
    protected $fillable = [
        'period_key',
        'month_label',
        'short_label',
        'bank_period_key',
        'period_date',
        'sort_order',
        'rev_rj',
        'rev_ri',
        'rev_nonmed',
        'revenue',
        'farmasi_exp',
        'cogs_non_pbf',
        'gross_profit',
        'opex',
        'ebitda',
        'depreciation',
        'ebit',
        'ki_bunga',
        'ki_pokok',
        'ebt',
        'cash_in',
        'out_pbf',
        'out_cogs',
        'out_opex',
        'out_pajak',
        'capex',
        'ki_bank',
        'pt_ssm',
        'cash_out',
        'net_cash',
        'ending_cash',
    ];

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'period_date' => 'date',
            'sort_order' => 'integer',
            'rev_rj' => 'decimal:2',
            'rev_ri' => 'decimal:2',
            'rev_nonmed' => 'decimal:2',
            'revenue' => 'decimal:2',
            'farmasi_exp' => 'decimal:2',
            'cogs_non_pbf' => 'decimal:2',
            'gross_profit' => 'decimal:2',
            'opex' => 'decimal:2',
            'ebitda' => 'decimal:2',
            'depreciation' => 'decimal:2',
            'ebit' => 'decimal:2',
            'ki_bunga' => 'decimal:2',
            'ki_pokok' => 'decimal:2',
            'ebt' => 'decimal:2',
            'cash_in' => 'decimal:2',
            'out_pbf' => 'decimal:2',
            'out_cogs' => 'decimal:2',
            'out_opex' => 'decimal:2',
            'out_pajak' => 'decimal:2',
            'capex' => 'decimal:2',
            'ki_bank' => 'decimal:2',
            'pt_ssm' => 'decimal:2',
            'cash_out' => 'decimal:2',
            'net_cash' => 'decimal:2',
            'ending_cash' => 'decimal:2',
        ];
    }
}
