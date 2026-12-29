<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class DashboardSetting extends Model
{
    protected $fillable = [
        'company_name',
        'as_of_date',
        'opening_cash',
        'closing_cash',
        'depreciation_annual',
        'depreciation_monthly',
        'bpjs_nov_receivable',
        'ap_vendor_total_count',
        'ar_customer_total_count',
        'excel_loaded',
        'excel_file_name',
    ];

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'as_of_date' => 'date',
            'opening_cash' => 'decimal:2',
            'closing_cash' => 'decimal:2',
            'depreciation_annual' => 'decimal:2',
            'depreciation_monthly' => 'decimal:2',
            'bpjs_nov_receivable' => 'decimal:2',
            'ap_vendor_total_count' => 'integer',
            'ar_customer_total_count' => 'integer',
            'excel_loaded' => 'boolean',
        ];
    }
}
