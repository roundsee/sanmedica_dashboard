<?php

namespace App\Http\Controllers;

use App\Models\Customer;
use App\Models\DashboardSetting;
use App\Models\Vendor;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\StreamedResponse;

class AgingExportController extends Controller
{
    public function __invoke(Request $request, string $type): StreamedResponse
    {
        if ($type === 'ap') {
            return $this->exportPayables();
        }

        return $this->exportReceivables($request->boolean('bpjs'));
    }

    private function exportPayables(): StreamedResponse
    {
        $rows = [['Vendor', 'Faktur', 'Belum JT', '1-30 Hari', '31-60 Hari', '61-90 Hari', '>90 Hari', 'Total Hutang']];

        $vendors = Vendor::query()->orderBy('sort_order')->get();

        foreach ($vendors as $vendor) {
            $rows[] = [
                $vendor->name,
                $vendor->invoice_count,
                (float) $vendor->current_amount,
                (float) $vendor->days_30,
                (float) $vendor->days_60,
                (float) $vendor->days_90,
                (float) $vendor->days_over_90,
                (float) $vendor->total_amount,
            ];
        }

        return $this->streamCsv('Aging_Hutang_San_Medical_Centre.csv', $rows);
    }

    private function exportReceivables(bool $includeBpjs): StreamedResponse
    {
        $rows = [['Penjamin / Asuransi', 'Invoice', '0-30 Hari', '31-60 Hari', '61-90 Hari', 'Total Piutang']];

        if ($includeBpjs) {
            $bpjsReceivable = (float) DashboardSetting::query()->value('bpjs_nov_receivable');

            $rows[] = ['BPJS Kesehatan (Billing Nov 2026)', 1, $bpjsReceivable, 0, 0, $bpjsReceivable];
        }

        $customers = Customer::query()->orderBy('sort_order')->get();

        foreach ($customers as $customer) {
            $rows[] = [
                $customer->name,
                $customer->invoice_count,
                (float) $customer->days_30,
                (float) $customer->days_60,
                (float) $customer->days_90,
                (float) $customer->total_amount,
            ];
        }

        return $this->streamCsv('Aging_Piutang_San_Medical_Centre.csv', $rows);
    }

    /**
     * @param  array<int, array<int, mixed>>  $rows
     */
    private function streamCsv(string $filename, array $rows): StreamedResponse
    {
        return response()->streamDownload(function () use ($rows): void {
            echo "\u{FEFF}";

            foreach ($rows as $row) {
                echo implode(',', array_map(
                    fn (mixed $cell): string => '"'.str_replace('"', '""', (string) $cell).'"',
                    $row,
                ))."\n";
            }
        }, $filename, [
            'Content-Type' => 'text/csv; charset=UTF-8',
        ]);
    }
}
