<?php

namespace Database\Seeders;

use App\Models\BankAccount;
use App\Models\BankBalance;
use App\Models\CashflowAssumption;
use App\Models\DashboardSetting;
use App\Models\FinancingFacility;
use App\Models\KiScheduleRow;
use App\Models\MonthlyFinancial;
use App\Models\PharmacyTopInvoice;
use App\Models\PnlSubCategory;
use App\Models\PnlSubItem;
use App\Services\AgingDataService;
use App\Services\DashboardSnapshot;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;

class DashboardSeeder extends Seeder
{
    /**
     * @var array<string, string>
     */
    private const PERIOD_DATES = [
        'aug31' => '2026-08-31',
        'sep30' => '2026-09-30',
        'okt31' => '2026-10-31',
        'nov30' => '2026-11-30',
        'sep' => '2026-09-30',
        'okt' => '2026-10-31',
        'nov' => '2026-11-30',
    ];

    public function __construct(
        private DashboardSnapshot $snapshot,
        private AgingDataService $agingData,
    ) {}

    /**
     * Seed the dashboard tables from the built-in snapshot dataset.
     */
    public function run(): void
    {
        $data = $this->snapshot->data();

        DB::transaction(function () use ($data): void {
            $this->clearCoreTables();
            $this->seedSettings($data);
            $this->seedFinancing($data);
            $this->seedCashflowAssumption($data);
            $this->seedBankBalances($data);
            $this->seedMonthlyFinancials($data);
            $this->seedPnlSubCategories($data);
            $this->seedPharmacyTopInvoices($data);
            $this->agingData->resetToDefault();
        });
    }

    private function clearCoreTables(): void
    {
        KiScheduleRow::query()->delete();
        FinancingFacility::query()->delete();
        BankBalance::query()->delete();
        BankAccount::query()->delete();
        MonthlyFinancial::query()->delete();
        PnlSubItem::query()->delete();
        PnlSubCategory::query()->delete();
        PharmacyTopInvoice::query()->delete();
        CashflowAssumption::query()->delete();
        DashboardSetting::query()->delete();
    }

    /**
     * @param  array<string, mixed>  $data
     */
    private function seedSettings(array $data): void
    {
        DashboardSetting::query()->create([
            'company_name' => 'San Medical Centre',
            'as_of_date' => '2026-11-30',
            'opening_cash' => $data['opening_aug31'],
            'closing_cash' => $data['closing_nov30'],
            'depreciation_annual' => $data['depr_annual'],
            'depreciation_monthly' => $data['depr_monthly'],
            'bpjs_nov_receivable' => $data['bpjs_nov_receivable'],
            'ap_vendor_total_count' => $data['ap_vendor_total_count'],
            'ar_customer_total_count' => $data['ar_cust_total_count'],
            'excel_loaded' => false,
            'excel_file_name' => null,
        ]);
    }

    /**
     * @param  array<string, mixed>  $data
     */
    private function seedFinancing(array $data): void
    {
        $meta = $data['ki_meta'];

        $facility = FinancingFacility::query()->create([
            'name' => 'KI BCA',
            'plafon_total' => $meta['plafon_total'],
            'remaining_principal' => $meta['sisa_pokok_nov30'],
            'monthly_principal' => $meta['pokok_bulanan'],
            'stage1_principal' => $meta['pokok_t1'],
            'stage2_principal_each' => $meta['pokok_t2_each'],
            'interest_rate' => 7.50,
        ]);

        $rows = [];
        foreach (array_values($data['ki_proj_12m']) as $index => $row) {
            $rows[] = [
                'sort_order' => $index,
                'month_label' => $row['month'],
                'short_label' => $row['short'],
                'days' => $row['days'],
                'pokok' => $row['pokok'],
                'bunga_exact' => $row['bunga_exact'],
                'bunga_flat' => $row['bunga_flat'],
                'bunga_t1' => $row['bunga_t1'],
                'bunga_t2_each' => $row['bunga_t2_each'],
                'sisa_pokok' => $row['sisa_pokok'],
            ];
        }

        $facility->scheduleRows()->createMany($rows);
    }

    /**
     * @param  array<string, mixed>  $data
     */
    private function seedCashflowAssumption(array $data): void
    {
        $avg = $data['monthly_avg_cashflow'];

        CashflowAssumption::query()->create([
            'in_ops' => $avg['in_ops'],
            'variable_pbf' => $avg['var_pbf'],
            'variable_cogs' => $avg['var_cogs'],
            'fixed_opex' => $avg['fix_opex'],
            'fixed_tax' => $avg['fix_pajak'],
            'ki_principal' => $avg['ki_pokok'],
            'ki_interest_flat' => $avg['ki_bunga_okt_flat'],
            'ki_total_flat' => $avg['ki_total_okt_flat'],
            'discretionary_capex' => $avg['discr_capex'],
            'discretionary_ssm' => $avg['discr_ssm'],
        ]);
    }

    /**
     * @param  array<string, mixed>  $data
     */
    private function seedBankBalances(array $data): void
    {
        foreach (array_values($data['bank_balances']) as $accountIndex => $bank) {
            $account = BankAccount::query()->create([
                'name' => $bank['bank'],
                'sort_order' => $accountIndex,
            ]);

            $rows = [];
            foreach (['aug31', 'sep30', 'okt31', 'nov30'] as $periodKey) {
                $rows[] = [
                    'period_key' => $periodKey,
                    'period_date' => self::PERIOD_DATES[$periodKey],
                    'balance' => $bank[$periodKey],
                ];
            }

            $account->balances()->createMany($rows);
        }
    }

    /**
     * @param  array<string, mixed>  $data
     */
    private function seedMonthlyFinancials(array $data): void
    {
        $moneyFields = [
            'rev_rj' => 'rev_rj',
            'rev_ri' => 'rev_ri',
            'rev_nonmed' => 'rev_nonmed',
            'revenue' => 'revenue',
            'farmasi_exp' => 'farmasi_exp',
            'cogs_non_pbf' => 'cogs_non_pbf',
            'gross_profit' => 'gross_profit',
            'opex' => 'opex',
            'ebitda' => 'ebitda',
            'depreciation' => 'depreciation',
            'ebit' => 'ebit',
            'ki_bunga' => 'ki_bunga',
            'ki_pokok' => 'ki_pokok',
            'ebt' => 'ebt',
            'cash_in' => 'cash_in',
            'out_pbf' => 'out_pbf',
            'out_cogs' => 'out_cogs',
            'out_opex' => 'out_opex',
            'out_pajak' => 'out_pajak',
            'capex' => 'capex',
            'ki_bank' => 'ki_bank',
            'pt_ssm' => 'pt_ssm',
            'cash_out' => 'cash_out',
            'net_cash' => 'net_cash',
            'ending_cash' => 'ending_cash',
        ];

        foreach (array_values($data['historical_monthly']) as $index => $row) {
            $attributes = [
                'period_key' => $row['key'],
                'month_label' => $row['month'],
                'short_label' => $row['short'],
                'bank_period_key' => $row['bankKey'],
                'period_date' => self::PERIOD_DATES[$row['key']],
                'sort_order' => $index,
            ];

            foreach ($moneyFields as $column => $sourceKey) {
                $attributes[$column] = $row[$sourceKey];
            }

            MonthlyFinancial::query()->create($attributes);
        }
    }

    /**
     * @param  array<string, mixed>  $data
     */
    private function seedPnlSubCategories(array $data): void
    {
        $groups = [
            PnlSubCategory::TYPE_COGS => $data['pnl_cogs_sub'],
            PnlSubCategory::TYPE_OPEX => $data['pnl_opex_sub'],
        ];

        foreach ($groups as $type => $categories) {
            foreach (array_values($categories) as $categoryIndex => $category) {
                $categoryModel = PnlSubCategory::query()->create([
                    'type' => $type,
                    'name' => $category['name'],
                    'sep_amount' => $category['sep'],
                    'okt_amount' => $category['okt'],
                    'nov_amount' => $category['nov'],
                    'sort_order' => $categoryIndex,
                ]);

                $items = [];
                foreach (array_values($category['items']) as $itemIndex => $item) {
                    $items[] = [
                        'item_date' => $item['tgl'],
                        'description' => $item['uraian'],
                        'amount' => $item['nilai'],
                        'sort_order' => $itemIndex,
                    ];
                }

                $categoryModel->items()->createMany($items);
            }
        }
    }

    /**
     * @param  array<string, mixed>  $data
     */
    private function seedPharmacyTopInvoices(array $data): void
    {
        foreach (array_values($data['farmasi_top_invs']) as $index => $invoice) {
            PharmacyTopInvoice::query()->create([
                'invoice_date' => $invoice['tgl'],
                'description' => $invoice['uraian'],
                'amount' => $invoice['nilai'],
                'sort_order' => $index,
            ]);
        }
    }
}
