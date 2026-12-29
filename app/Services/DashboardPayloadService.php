<?php

namespace App\Services;

use App\Models\AgingBucket;
use App\Models\AgingBucketInvoice;
use App\Models\AgingBucketParty;
use App\Models\BankAccount;
use App\Models\CashflowAssumption;
use App\Models\Customer;
use App\Models\DashboardSetting;
use App\Models\FinancingFacility;
use App\Models\KiScheduleRow;
use App\Models\MonthlyFinancial;
use App\Models\PayableInvoice;
use App\Models\PharmacyTopInvoice;
use App\Models\PnlSubCategory;
use App\Models\PnlSubItem;
use App\Models\ReceivableInvoice;
use App\Models\Vendor;

class DashboardPayloadService
{
    /**
     * Build the JSON payload consumed by the dashboard's JavaScript layer.
     *
     * @return array<string, mixed>
     */
    public function build(): array
    {
        $settings = DashboardSetting::query()->firstOrFail();
        $facility = FinancingFacility::query()
            ->with(['scheduleRows' => fn ($query) => $query->orderBy('sort_order')])
            ->firstOrFail();
        $assumption = CashflowAssumption::query()->firstOrFail();

        return [
            'opening_aug31' => (float) $settings->opening_cash,
            'closing_nov30' => (float) $settings->closing_cash,
            'depr_annual' => (float) $settings->depreciation_annual,
            'depr_monthly' => (float) $settings->depreciation_monthly,
            'bpjs_nov_receivable' => (float) $settings->bpjs_nov_receivable,
            'ap_vendor_total_count' => $settings->ap_vendor_total_count,
            'ar_cust_total_count' => $settings->ar_customer_total_count,
            'excel_loaded' => $settings->excel_loaded,
            'excel_file_name' => $settings->excel_file_name,
            'ki_meta' => [
                'plafon_total' => (float) $facility->plafon_total,
                'sisa_pokok_nov30' => (float) $facility->remaining_principal,
                'pokok_bulanan' => (float) $facility->monthly_principal,
                'pokok_t1' => (float) $facility->stage1_principal,
                'pokok_t2_each' => (float) $facility->stage2_principal_each,
            ],
            'bank_balances' => $this->bankBalances(),
            'historical_monthly' => $this->historicalMonthly(),
            'monthly_avg_cashflow' => [
                'in_ops' => (float) $assumption->in_ops,
                'var_pbf' => (float) $assumption->variable_pbf,
                'var_cogs' => (float) $assumption->variable_cogs,
                'fix_opex' => (float) $assumption->fixed_opex,
                'fix_pajak' => (float) $assumption->fixed_tax,
                'ki_pokok' => (float) $assumption->ki_principal,
                'ki_bunga_okt_flat' => (float) $assumption->ki_interest_flat,
                'ki_total_okt_flat' => (float) $assumption->ki_total_flat,
                'discr_capex' => (float) $assumption->discretionary_capex,
                'discr_ssm' => (float) $assumption->discretionary_ssm,
            ],
            'ki_proj_12m' => $this->kiSchedule($facility),
            'pnl_cogs_sub' => $this->pnlSubs(PnlSubCategory::TYPE_COGS),
            'pnl_opex_sub' => $this->pnlSubs(PnlSubCategory::TYPE_OPEX),
            'farmasi_top_invs' => $this->pharmacyTopInvoices(),
            'ap_buckets' => $this->buckets(AgingBucket::TYPE_AP),
            'ar_buckets' => $this->buckets(AgingBucket::TYPE_AR),
            'ap_vendors' => $this->vendors(),
            'ar_customers' => $this->customers(),
        ];
    }

    /**
     * @return array<int, array<string, float|string>>
     */
    private function bankBalances(): array
    {
        $periodKeys = ['aug31', 'sep30', 'okt31', 'nov30'];

        return BankAccount::query()
            ->with('balances')
            ->orderBy('sort_order')
            ->get()
            ->map(function (BankAccount $account) use ($periodKeys): array {
                $balances = $account->balances->keyBy('period_key');
                $row = ['bank' => $account->name];

                foreach ($periodKeys as $periodKey) {
                    $row[$periodKey] = (float) ($balances->get($periodKey)?->balance ?? 0);
                }

                return $row;
            })
            ->all();
    }

    /**
     * @return array<int, array<string, float|string>>
     */
    private function historicalMonthly(): array
    {
        $moneyFields = [
            'rev_rj', 'rev_ri', 'rev_nonmed', 'revenue', 'farmasi_exp', 'cogs_non_pbf', 'gross_profit',
            'opex', 'ebitda', 'depreciation', 'ebit', 'ki_bunga', 'ki_pokok', 'ebt', 'cash_in', 'out_pbf',
            'out_cogs', 'out_opex', 'out_pajak', 'capex', 'ki_bank', 'pt_ssm', 'cash_out', 'net_cash', 'ending_cash',
        ];

        return MonthlyFinancial::query()
            ->orderBy('sort_order')
            ->get()
            ->map(function (MonthlyFinancial $row) use ($moneyFields): array {
                $item = [
                    'key' => $row->period_key,
                    'month' => $row->month_label,
                    'short' => $row->short_label,
                    'bankKey' => $row->bank_period_key,
                ];

                foreach ($moneyFields as $field) {
                    $item[$field] = (float) $row->{$field};
                }

                return $item;
            })
            ->all();
    }

    /**
     * @return array<int, array<string, float|int|string>>
     */
    private function kiSchedule(FinancingFacility $facility): array
    {
        return $facility->scheduleRows
            ->map(fn (KiScheduleRow $row): array => [
                'month' => $row->month_label,
                'short' => $row->short_label,
                'days' => $row->days,
                'pokok' => (float) $row->pokok,
                'bunga_exact' => (float) $row->bunga_exact,
                'bunga_flat' => (float) $row->bunga_flat,
                'bunga_t1' => (float) $row->bunga_t1,
                'bunga_t2_each' => (float) $row->bunga_t2_each,
                'sisa_pokok' => (float) $row->sisa_pokok,
            ])
            ->all();
    }

    /**
     * @return array<int, array<string, mixed>>
     */
    private function pnlSubs(string $type): array
    {
        return PnlSubCategory::query()
            ->where('type', $type)
            ->with(['items' => fn ($query) => $query->orderBy('sort_order')])
            ->orderBy('sort_order')
            ->get()
            ->map(fn (PnlSubCategory $category): array => [
                'name' => $category->name,
                'sep' => (float) $category->sep_amount,
                'okt' => (float) $category->okt_amount,
                'nov' => (float) $category->nov_amount,
                'items' => $category->items
                    ->map(fn (PnlSubItem $item): array => [
                        'tgl' => $item->item_date?->format('Y-m-d') ?? '-',
                        'uraian' => $item->description,
                        'nilai' => (float) $item->amount,
                    ])
                    ->all(),
            ])
            ->all();
    }

    /**
     * @return array<int, array<string, float|string>>
     */
    private function pharmacyTopInvoices(): array
    {
        return PharmacyTopInvoice::query()
            ->orderBy('sort_order')
            ->get()
            ->map(fn (PharmacyTopInvoice $invoice): array => [
                'tgl' => $invoice->invoice_date?->format('Y-m-d') ?? '-',
                'uraian' => $invoice->description,
                'nilai' => (float) $invoice->amount,
            ])
            ->all();
    }

    /**
     * @return array<int, array<string, mixed>>
     */
    private function buckets(string $type): array
    {
        return AgingBucket::query()
            ->where('type', $type)
            ->with([
                'parties' => fn ($query) => $query->orderBy('sort_order'),
                'invoices' => fn ($query) => $query->orderBy('sort_order'),
            ])
            ->orderBy('sort_order')
            ->get()
            ->map(function (AgingBucket $bucket) use ($type): array {
                $base = [
                    'key' => $bucket->bucket_key,
                    'label' => $bucket->label,
                    'color' => $bucket->color,
                    'total' => (float) $bucket->total,
                    'inv_cnt' => $bucket->invoice_count,
                ];

                if ($type === AgingBucket::TYPE_AP) {
                    return $base + [
                        'vendor_cnt' => $bucket->party_count,
                        'vendors' => $bucket->parties
                            ->map(fn (AgingBucketParty $party): array => [
                                'name' => $party->name,
                                'cnt' => $party->invoice_count,
                                'total' => (float) $party->total,
                            ])
                            ->all(),
                        'invs' => $bucket->invoices
                            ->map(fn (AgingBucketInvoice $invoice): array => [
                                'vendor' => $invoice->party_name,
                                'no' => $invoice->invoice_no,
                                'jt' => $invoice->due_date?->format('Y-m-d') ?? '-',
                                'od' => (int) $invoice->overdue_days,
                                'saldo' => (float) $invoice->balance,
                            ])
                            ->all(),
                    ];
                }

                return $base + [
                    'cust_cnt' => $bucket->party_count,
                    'customers' => $bucket->parties
                        ->map(fn (AgingBucketParty $party): array => [
                            'name' => $party->name,
                            'cnt' => $party->invoice_count,
                            'total' => (float) $party->total,
                        ])
                        ->all(),
                    'invs' => $bucket->invoices
                        ->map(fn (AgingBucketInvoice $invoice): array => [
                            'cust' => $invoice->party_name,
                            'no' => $invoice->invoice_no,
                            'tgl' => $invoice->invoice_date?->format('Y-m-d') ?? '-',
                            'age' => (int) $invoice->age_days,
                            'saldo' => (float) $invoice->balance,
                        ])
                        ->all(),
                ];
            })
            ->all();
    }

    /**
     * @return array<int, array<string, mixed>>
     */
    private function vendors(): array
    {
        return Vendor::query()
            ->with(['invoices' => fn ($query) => $query->orderBy('sort_order')])
            ->orderBy('sort_order')
            ->get()
            ->map(fn (Vendor $vendor): array => [
                'name' => $vendor->name,
                'cnt' => $vendor->invoice_count,
                'cur' => (float) $vendor->current_amount,
                'd30' => (float) $vendor->days_30,
                'd60' => (float) $vendor->days_60,
                'd90' => (float) $vendor->days_90,
                'd90p' => (float) $vendor->days_over_90,
                'total' => (float) $vendor->total_amount,
                'is_aggregate' => $vendor->is_aggregate,
                'invs' => $vendor->invoices
                    ->map(fn (PayableInvoice $invoice): array => [
                        'no' => $invoice->invoice_no,
                        'tgl' => $invoice->invoice_date?->format('Y-m-d') ?? '-',
                        'jt' => $invoice->due_date?->format('Y-m-d') ?? '-',
                        'od' => (int) $invoice->overdue_days,
                        'saldo' => (float) $invoice->balance,
                    ])
                    ->all(),
            ])
            ->all();
    }

    /**
     * @return array<int, array<string, mixed>>
     */
    private function customers(): array
    {
        return Customer::query()
            ->with(['invoices' => fn ($query) => $query->orderBy('sort_order')])
            ->orderBy('sort_order')
            ->get()
            ->map(fn (Customer $customer): array => [
                'name' => $customer->name,
                'cnt' => $customer->invoice_count,
                'd30' => (float) $customer->days_30,
                'd60' => (float) $customer->days_60,
                'd90' => (float) $customer->days_90,
                'total' => (float) $customer->total_amount,
                'is_aggregate' => $customer->is_aggregate,
                'invs' => $customer->invoices
                    ->map(fn (ReceivableInvoice $invoice): array => [
                        'no' => $invoice->invoice_no,
                        'tgl' => $invoice->invoice_date?->format('Y-m-d') ?? '-',
                        'age' => $invoice->age_days,
                        'saldo' => (float) $invoice->balance,
                    ])
                    ->all(),
            ])
            ->all();
    }
}
