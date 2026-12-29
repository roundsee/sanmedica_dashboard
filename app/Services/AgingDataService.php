<?php

namespace App\Services;

use App\Models\AgingBucket;
use App\Models\AgingBucketInvoice;
use App\Models\AgingBucketParty;
use App\Models\Customer;
use App\Models\DashboardSetting;
use App\Models\PayableInvoice;
use App\Models\ReceivableInvoice;
use App\Models\Vendor;
use Carbon\Carbon;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;
use PhpOffice\PhpSpreadsheet\IOFactory;
use PhpOffice\PhpSpreadsheet\Shared\Date as ExcelDate;
use PhpOffice\PhpSpreadsheet\Spreadsheet;
use PhpOffice\PhpSpreadsheet\Worksheet\Worksheet;
use Throwable;

class AgingDataService
{
    /**
     * @var array<string, array{label: string, color: string}>
     */
    private const PAYABLE_BUCKETS = [
        'cur' => ['label' => 'Belum Jatuh Tempo', 'color' => '#1E3A8A'],
        'd30' => ['label' => 'Lewat JT 1–30 Hari', 'color' => '#0EA5E9'],
        'd60' => ['label' => 'Lewat JT 31–60 Hari', 'color' => '#F59E0B'],
        'd90' => ['label' => 'Lewat JT 61–90 Hari', 'color' => '#F97316'],
        'd90p' => ['label' => 'Lewat JT >90 Hari', 'color' => '#E11D48'],
    ];

    /**
     * @var array<string, array{label: string, color: string}>
     */
    private const RECEIVABLE_BUCKETS = [
        'd30' => ['label' => '0–30 Hari (Korporasi/Asuransi)', 'color' => '#1E3A8A'],
        'd60' => ['label' => '31–60 Hari', 'color' => '#F59E0B'],
        'd90' => ['label' => '61–90 Hari', 'color' => '#E11D48'],
    ];

    public function __construct(private DashboardSnapshot $snapshot) {}

    /**
     * Restore the aging tables to the built-in summary dataset.
     */
    public function resetToDefault(): void
    {
        $data = $this->snapshot->data();

        DB::transaction(function () use ($data): void {
            $settings = DashboardSetting::query()->firstOrFail();

            $this->replacePayables(
                $this->defaultPayableVendors($data['ap_vendors']),
                $this->defaultPayableBuckets($data['ap_buckets']),
            );
            $this->replaceReceivables(
                $this->defaultReceivableCustomers($data['ar_customers']),
                $this->defaultReceivableBuckets($data['ar_buckets']),
            );

            $settings->update([
                'ap_vendor_total_count' => (int) $data['ap_vendor_total_count'],
                'ar_customer_total_count' => (int) $data['ar_cust_total_count'],
                'excel_loaded' => false,
                'excel_file_name' => null,
            ]);
        });
    }

    /**
     * Import full vendor/customer aging data from an uploaded Excel workbook.
     *
     * @return array{ap: int, ar: int}
     */
    public function import(UploadedFile $file): array
    {
        $spreadsheet = $this->loadSpreadsheet($file);

        try {
            $settings = DashboardSetting::query()->firstOrFail();
            $asOf = $settings->as_of_date->copy()->startOfDay();
            $sheetNames = $spreadsheet->getSheetNames();

            $payableSheet = $this->findPayableSheet($sheetNames);
            $receivableSheet = $this->findReceivableSheet($sheetNames);

            $payable = $payableSheet !== null
                ? $this->parsePayables($this->sheetRows($spreadsheet, $payableSheet), $asOf)
                : null;
            $receivable = $receivableSheet !== null
                ? $this->parseReceivables($this->sheetRows($spreadsheet, $receivableSheet), $asOf)
                : null;

            if ($payable === null && $receivable === null) {
                throw ValidationException::withMessages([
                    'file' => 'Sheet BUKU_MUTASI_HUTANG / BUKU_MUTASI_PIUTANG tidak ditemukan atau kolom tidak terbaca.',
                ]);
            }

            DB::transaction(function () use ($payable, $receivable, $settings, $file): void {
                if ($payable !== null) {
                    $this->replacePayables($payable['vendors'], $payable['buckets']);
                    $settings->ap_vendor_total_count = count($payable['vendors']);
                }

                if ($receivable !== null) {
                    $this->replaceReceivables($receivable['customers'], $receivable['buckets']);
                    $settings->ar_customer_total_count = count($receivable['customers']);
                }

                $settings->excel_loaded = true;
                $settings->excel_file_name = $file->getClientOriginalName();
                $settings->save();
            });

            return [
                'ap' => $payable !== null ? count($payable['vendors']) : 0,
                'ar' => $receivable !== null ? count($receivable['customers']) : 0,
            ];
        } finally {
            $spreadsheet->disconnectWorksheets();
        }
    }

    private function loadSpreadsheet(UploadedFile $file): Spreadsheet
    {
        try {
            $reader = IOFactory::createReaderForFile($file->getRealPath());
            $reader->setReadDataOnly(true);

            return $reader->load($file->getRealPath());
        } catch (Throwable $exception) {
            throw ValidationException::withMessages([
                'file' => 'Gagal membaca file Excel: '.$exception->getMessage(),
            ]);
        }
    }

    /**
     * @param  array<int, array<string, mixed>>  $vendors
     * @param  array<int, array<string, mixed>>  $buckets
     */
    private function replacePayables(array $vendors, array $buckets): void
    {
        $bucketIds = AgingBucket::query()->where('type', AgingBucket::TYPE_AP)->pluck('id');
        AgingBucketInvoice::query()->whereIn('aging_bucket_id', $bucketIds)->delete();
        AgingBucketParty::query()->whereIn('aging_bucket_id', $bucketIds)->delete();
        AgingBucket::query()->whereIn('id', $bucketIds)->delete();
        PayableInvoice::query()->delete();
        Vendor::query()->delete();

        foreach ($buckets as $bucketIndex => $bucket) {
            $bucketModel = AgingBucket::query()->create([
                'type' => AgingBucket::TYPE_AP,
                'bucket_key' => $bucket['key'],
                'label' => $bucket['label'],
                'color' => $bucket['color'],
                'total' => $bucket['total'],
                'invoice_count' => $bucket['inv_cnt'],
                'party_count' => $bucket['party_cnt'],
                'sort_order' => $bucketIndex,
            ]);

            $partyRows = [];
            foreach (array_values($bucket['parties']) as $partyIndex => $party) {
                $partyRows[] = [
                    'aging_bucket_id' => $bucketModel->id,
                    'name' => $party['name'],
                    'invoice_count' => (int) $party['cnt'],
                    'total' => (float) $party['total'],
                    'sort_order' => $partyIndex,
                ];
            }
            $this->insertRows(AgingBucketParty::class, $partyRows);

            $invoiceRows = [];
            foreach (array_values($bucket['invs']) as $invoiceIndex => $invoice) {
                $invoiceRows[] = [
                    'aging_bucket_id' => $bucketModel->id,
                    'party_name' => $invoice['vendor'],
                    'invoice_no' => $invoice['no'],
                    'invoice_date' => null,
                    'due_date' => $this->normalizeDate($invoice['jt'] ?? null),
                    'overdue_days' => (int) $invoice['od'],
                    'age_days' => null,
                    'balance' => (float) $invoice['saldo'],
                    'sort_order' => $invoiceIndex,
                ];
            }
            $this->insertRows(AgingBucketInvoice::class, $invoiceRows);
        }

        foreach (array_values($vendors) as $vendorIndex => $vendor) {
            $vendorModel = Vendor::query()->create([
                'name' => $vendor['name'],
                'invoice_count' => (int) $vendor['cnt'],
                'current_amount' => (float) $vendor['cur'],
                'days_30' => (float) $vendor['d30'],
                'days_60' => (float) $vendor['d60'],
                'days_90' => (float) $vendor['d90'],
                'days_over_90' => (float) $vendor['d90p'],
                'total_amount' => (float) $vendor['total'],
                'is_aggregate' => (bool) ($vendor['is_aggregate'] ?? false),
                'sort_order' => $vendorIndex,
            ]);

            $invoiceRows = [];
            foreach (array_values($vendor['invs']) as $invoiceIndex => $invoice) {
                $invoiceRows[] = [
                    'vendor_id' => $vendorModel->id,
                    'invoice_no' => (string) $invoice['no'],
                    'invoice_date' => $this->normalizeDate($invoice['tgl'] ?? null),
                    'due_date' => $this->normalizeDate($invoice['jt'] ?? null),
                    'overdue_days' => (int) $invoice['od'],
                    'balance' => (float) $invoice['saldo'],
                    'sort_order' => $invoiceIndex,
                ];
            }
            $this->insertRows(PayableInvoice::class, $invoiceRows);
        }
    }

    /**
     * @param  array<int, array<string, mixed>>  $customers
     * @param  array<int, array<string, mixed>>  $buckets
     */
    private function replaceReceivables(array $customers, array $buckets): void
    {
        $bucketIds = AgingBucket::query()->where('type', AgingBucket::TYPE_AR)->pluck('id');
        AgingBucketInvoice::query()->whereIn('aging_bucket_id', $bucketIds)->delete();
        AgingBucketParty::query()->whereIn('aging_bucket_id', $bucketIds)->delete();
        AgingBucket::query()->whereIn('id', $bucketIds)->delete();
        ReceivableInvoice::query()->delete();
        Customer::query()->delete();

        foreach ($buckets as $bucketIndex => $bucket) {
            $bucketModel = AgingBucket::query()->create([
                'type' => AgingBucket::TYPE_AR,
                'bucket_key' => $bucket['key'],
                'label' => $bucket['label'],
                'color' => $bucket['color'],
                'total' => $bucket['total'],
                'invoice_count' => $bucket['inv_cnt'],
                'party_count' => $bucket['party_cnt'],
                'sort_order' => $bucketIndex,
            ]);

            $partyRows = [];
            foreach (array_values($bucket['parties']) as $partyIndex => $party) {
                $partyRows[] = [
                    'aging_bucket_id' => $bucketModel->id,
                    'name' => $party['name'],
                    'invoice_count' => (int) $party['cnt'],
                    'total' => (float) $party['total'],
                    'sort_order' => $partyIndex,
                ];
            }
            $this->insertRows(AgingBucketParty::class, $partyRows);

            $invoiceRows = [];
            foreach (array_values($bucket['invs']) as $invoiceIndex => $invoice) {
                $invoiceRows[] = [
                    'aging_bucket_id' => $bucketModel->id,
                    'party_name' => $invoice['cust'],
                    'invoice_no' => $invoice['no'],
                    'invoice_date' => $this->normalizeDate($invoice['tgl'] ?? null),
                    'due_date' => null,
                    'overdue_days' => null,
                    'age_days' => (int) $invoice['age'],
                    'balance' => (float) $invoice['saldo'],
                    'sort_order' => $invoiceIndex,
                ];
            }
            $this->insertRows(AgingBucketInvoice::class, $invoiceRows);
        }

        foreach (array_values($customers) as $customerIndex => $customer) {
            $customerModel = Customer::query()->create([
                'name' => $customer['name'],
                'invoice_count' => (int) $customer['cnt'],
                'days_30' => (float) $customer['d30'],
                'days_60' => (float) $customer['d60'],
                'days_90' => (float) $customer['d90'],
                'total_amount' => (float) $customer['total'],
                'is_aggregate' => (bool) ($customer['is_aggregate'] ?? false),
                'sort_order' => $customerIndex,
            ]);

            $invoiceRows = [];
            foreach (array_values($customer['invs']) as $invoiceIndex => $invoice) {
                $invoiceRows[] = [
                    'customer_id' => $customerModel->id,
                    'invoice_no' => (string) $invoice['no'],
                    'invoice_date' => $this->normalizeDate($invoice['tgl'] ?? null),
                    'age_days' => (int) $invoice['age'],
                    'balance' => (float) $invoice['saldo'],
                    'sort_order' => $invoiceIndex,
                ];
            }
            $this->insertRows(ReceivableInvoice::class, $invoiceRows);
        }
    }

    /**
     * @param  class-string<Model>  $modelClass
     * @param  array<int, array<string, mixed>>  $rows
     */
    private function insertRows(string $modelClass, array $rows): void
    {
        if ($rows === []) {
            return;
        }

        $now = now();
        $rows = array_map(fn (array $row): array => $row + ['created_at' => $now, 'updated_at' => $now], $rows);

        foreach (array_chunk($rows, 100) as $chunk) {
            $modelClass::query()->insert($chunk);
        }
    }

    /**
     * @param  array<int, array<string, mixed>>  $vendors
     * @return array<int, array<string, mixed>>
     */
    private function defaultPayableVendors(array $vendors): array
    {
        return array_map(fn (array $vendor): array => [
            'name' => $vendor['name'],
            'cnt' => (int) $vendor['cnt'],
            'cur' => (float) $vendor['cur'],
            'd30' => (float) $vendor['d30'],
            'd60' => (float) $vendor['d60'],
            'd90' => (float) $vendor['d90'],
            'd90p' => (float) $vendor['d90p'],
            'total' => (float) $vendor['total'],
            'is_aggregate' => str_starts_with($vendor['name'], 'Vendor Lainnya'),
            'invs' => $vendor['invs'],
        ], $vendors);
    }

    /**
     * @param  array<int, array<string, mixed>>  $buckets
     * @return array<int, array<string, mixed>>
     */
    private function defaultPayableBuckets(array $buckets): array
    {
        return array_map(fn (array $bucket): array => [
            'key' => $bucket['key'],
            'label' => $bucket['label'],
            'color' => $bucket['color'],
            'total' => (float) $bucket['total'],
            'inv_cnt' => (int) $bucket['inv_cnt'],
            'party_cnt' => (int) $bucket['vendor_cnt'],
            'parties' => $bucket['vendors'],
            'invs' => $bucket['invs'],
        ], $buckets);
    }

    /**
     * @param  array<int, array<string, mixed>>  $customers
     * @return array<int, array<string, mixed>>
     */
    private function defaultReceivableCustomers(array $customers): array
    {
        return array_map(fn (array $customer): array => [
            'name' => $customer['name'],
            'cnt' => (int) $customer['cnt'],
            'd30' => (float) $customer['d30'],
            'd60' => (float) $customer['d60'],
            'd90' => (float) $customer['d90'],
            'total' => (float) $customer['total'],
            'is_aggregate' => str_starts_with($customer['name'], 'Penjamin Lainnya'),
            'invs' => $customer['invs'],
        ], $customers);
    }

    /**
     * @param  array<int, array<string, mixed>>  $buckets
     * @return array<int, array<string, mixed>>
     */
    private function defaultReceivableBuckets(array $buckets): array
    {
        return array_map(fn (array $bucket): array => [
            'key' => $bucket['key'],
            'label' => $bucket['label'],
            'color' => $bucket['color'],
            'total' => (float) $bucket['total'],
            'inv_cnt' => (int) $bucket['inv_cnt'],
            'party_cnt' => (int) $bucket['cust_cnt'],
            'parties' => $bucket['customers'],
            'invs' => $bucket['invs'],
        ], $buckets);
    }

    /**
     * @param  array<int, string>  $names
     */
    private function findPayableSheet(array $names): ?string
    {
        $upper = array_map(fn (string $name): string => strtoupper(trim($name)), $names);

        foreach ($upper as $index => $name) {
            if ($name === 'BUKU_MUTASI_HUTANG') {
                return $names[$index];
            }
        }
        foreach ($upper as $index => $name) {
            if (str_contains($name, 'BUKU_MUTASI_HUTANG')) {
                return $names[$index];
            }
        }
        foreach ($upper as $index => $name) {
            if (str_contains($name, 'MUTASI_HUTANG') && ! str_contains($name, 'PER_VENDOR')) {
                return $names[$index];
            }
        }
        foreach ($upper as $index => $name) {
            if (str_contains($name, 'HUTANG')) {
                return $names[$index];
            }
        }

        return null;
    }

    /**
     * @param  array<int, string>  $names
     */
    private function findReceivableSheet(array $names): ?string
    {
        $upper = array_map(fn (string $name): string => strtoupper(trim($name)), $names);

        foreach ($upper as $index => $name) {
            if ($name === 'BUKU_MUTASI_PIUTANG') {
                return $names[$index];
            }
        }
        foreach ($upper as $index => $name) {
            if (str_contains($name, 'BUKU_MUTASI_PIUTANG')) {
                return $names[$index];
            }
        }
        foreach ($upper as $index => $name) {
            if (str_contains($name, 'MUTASI_PIUTANG') && ! str_contains($name, 'PER_CUSTOMER')) {
                return $names[$index];
            }
        }
        foreach ($upper as $index => $name) {
            if (str_contains($name, 'PIUTANG')) {
                return $names[$index];
            }
        }

        return null;
    }

    /**
     * @return array<int, array<int, mixed>>
     */
    private function sheetRows(Spreadsheet $spreadsheet, string $sheetName): array
    {
        $sheet = $spreadsheet->getSheetByName($sheetName);

        if (! $sheet instanceof Worksheet) {
            return [];
        }

        return $sheet->toArray(null, true, false, false);
    }

    /**
     * @param  array<int, array<int, mixed>>  $rows
     * @return array{vendors: array<int, array<string, mixed>>, buckets: array<int, array<string, mixed>>}|null
     */
    private function parsePayables(array $rows, Carbon $asOf): ?array
    {
        $headerRowIndex = $this->findHeaderRow($rows, ['vendor_supplier', 'vendor', 'supplier', 'pemasok', 'no_faktur']);
        $headers = $this->normalizeHeaders($rows[$headerRowIndex] ?? []);

        $vendorIndex = $this->findColumnIndex($headers, ['vendor_supplier', 'vendor', 'supplier', 'pemasok', 'nama']);

        if ($vendorIndex < 0) {
            return null;
        }

        $invoiceNoIndex = $this->findColumnIndex($headers, ['no_faktur', 'faktur', 'no_inv', 'invoice', 'dokumen', 'no.']);
        $invoiceDateIndex = $this->findColumnIndex($headers, ['tanggal', 'tgl', 'date'], ['jt', 'jatuh', 'tempo', 'bayar', 'lunas']);
        $dueDateIndex = $this->findColumnIndex($headers, ['jatuh_tempo', 'jatuh tempo', 'tgl_jt', 'tgl jt', 'jt', 'due']);
        $balanceIndex = $this->findColumnIndex($headers, ['saldo_hutang', 'saldo', 'sisa', 'outstanding']);
        $purchaseIndex = $this->findColumnIndex($headers, ['pembelian_final', 'final', 'pembelian', 'tagihan', 'total', 'nilai'], ['bayar', 'diskon', 'ppn']);
        $paidIndex = $this->findColumnIndex($headers, ['pbf_final', 'pembayaran', 'bayar', 'lunas', 'paid']);

        $vendors = [];
        $buckets = $this->emptyBuckets(self::PAYABLE_BUCKETS);

        for ($rowIndex = $headerRowIndex + 1, $rowCount = count($rows); $rowIndex < $rowCount; $rowIndex++) {
            $row = $rows[$rowIndex] ?? [];

            if ($row === []) {
                continue;
            }

            $vendorName = $this->cleanText($row[$vendorIndex] ?? '');
            if ($vendorName === '' || preg_match('/^(total|jumlah)/i', $vendorName) === 1) {
                continue;
            }

            $balance = $balanceIndex >= 0 ? $this->parseNumber($row[$balanceIndex] ?? null) : 0.0;
            if ($balanceIndex < 0 && $purchaseIndex >= 0) {
                $balance = $this->parseNumber($row[$purchaseIndex] ?? null)
                    - ($paidIndex >= 0 ? $this->parseNumber($row[$paidIndex] ?? null) : 0.0);
            }

            if ($balance <= 1) {
                continue;
            }

            $invoiceDate = $invoiceDateIndex >= 0 ? $this->parseDate($row[$invoiceDateIndex] ?? null) : null;
            $dueDate = ($dueDateIndex >= 0 ? $this->parseDate($row[$dueDateIndex] ?? null) : null)
                ?? $invoiceDate?->copy()->addDays(30);
            $overdueDays = $dueDate !== null ? $this->daysBetween($dueDate, $asOf) : 0;
            $bucketKey = match (true) {
                $overdueDays <= 0 => 'cur',
                $overdueDays <= 30 => 'd30',
                $overdueDays <= 60 => 'd60',
                $overdueDays <= 90 => 'd90',
                default => 'd90p',
            };

            $invoiceNo = trim((string) ($invoiceNoIndex >= 0 ? ($row[$invoiceNoIndex] ?? '') : ''));
            if ($invoiceNo === '') {
                $invoiceNo = 'Faktur Tanpa Nomor';
            }

            if (! isset($vendors[$vendorName])) {
                $vendors[$vendorName] = [
                    'name' => $vendorName,
                    'cnt' => 0,
                    'cur' => 0.0,
                    'd30' => 0.0,
                    'd60' => 0.0,
                    'd90' => 0.0,
                    'd90p' => 0.0,
                    'total' => 0.0,
                    'is_aggregate' => false,
                    'invs' => [],
                ];
            }

            $vendors[$vendorName]['cnt']++;
            $vendors[$vendorName][$bucketKey] += $balance;
            $vendors[$vendorName]['total'] += $balance;
            $vendors[$vendorName]['invs'][] = [
                'no' => $invoiceNo,
                'tgl' => $invoiceDate?->format('Y-m-d'),
                'jt' => $dueDate?->format('Y-m-d'),
                'od' => $overdueDays,
                'saldo' => $balance,
            ];

            $buckets[$bucketKey]['total'] += $balance;
            $buckets[$bucketKey]['inv_cnt']++;
            $buckets[$bucketKey]['parties'][$vendorName] ??= ['name' => $vendorName, 'cnt' => 0, 'total' => 0.0];
            $buckets[$bucketKey]['parties'][$vendorName]['cnt']++;
            $buckets[$bucketKey]['parties'][$vendorName]['total'] += $balance;
            $buckets[$bucketKey]['invs'][] = [
                'vendor' => $vendorName,
                'no' => $invoiceNo,
                'jt' => $dueDate?->format('Y-m-d'),
                'od' => $overdueDays,
                'saldo' => $balance,
            ];
        }

        if ($vendors === []) {
            return null;
        }

        foreach ($vendors as &$vendor) {
            usort($vendor['invs'], fn (array $a, array $b): int => $b['saldo'] <=> $a['saldo']);
        }
        unset($vendor);

        $vendors = array_values($vendors);
        usort($vendors, fn (array $a, array $b): int => $b['total'] <=> $a['total']);

        return [
            'vendors' => $vendors,
            'buckets' => $this->finalizeBuckets($buckets, 15),
        ];
    }

    /**
     * @param  array<int, array<int, mixed>>  $rows
     * @return array{customers: array<int, array<string, mixed>>, buckets: array<int, array<string, mixed>>}|null
     */
    private function parseReceivables(array $rows, Carbon $asOf): ?array
    {
        $headerRowIndex = $this->findHeaderRow($rows, ['nama_asuransi', 'no_invoice', 'customer', 'penjamin', 'asuransi']);
        $headers = $this->normalizeHeaders($rows[$headerRowIndex] ?? []);

        $customerIndex = $this->findColumnIndex($headers, ['nama_asuransi', 'asuransi', 'customer', 'penjamin', 'perusahaan', 'nama'], ['pembayar']);

        if ($customerIndex < 0) {
            return null;
        }

        $invoiceNoIndex = $this->findColumnIndex($headers, ['no_invoice_clean', 'no_invoice', 'invoice', 'no_inv', 'no inv', 'faktur', 'dokumen', 'no.'], ['tgl', 'tanggal']);
        $invoiceDateIndex = $this->findColumnIndex($headers, ['tgl_invoice', 'tanggal_invoice', 'tgl invoice', 'tanggal invoice']);
        $dateFallbackIndex = $this->findColumnIndex($headers, ['tgl_transaksi', 'tgl', 'tanggal', 'date'], ['bayar', 'lunas', 'terima', 'jt', 'jatuh']);
        $balanceIndex = $this->findColumnIndex($headers, ['saldo_piutang', 'saldo', 'sisa', 'outstanding']);
        $salesIndex = $this->findColumnIndex($headers, ['penjualan_inv', 'penjualan', 'tagihan', 'total', 'nilai', 'jumlah'], ['terima', 'bayar']);
        $receivedIndex = $this->findColumnIndex($headers, ['penerimaan_piutang', 'penerimaan', 'bayar', 'lunas', 'paid']);

        $customers = [];
        $buckets = $this->emptyBuckets(self::RECEIVABLE_BUCKETS);

        for ($rowIndex = $headerRowIndex + 1, $rowCount = count($rows); $rowIndex < $rowCount; $rowIndex++) {
            $row = $rows[$rowIndex] ?? [];

            if ($row === []) {
                continue;
            }

            $customerName = $this->cleanText($row[$customerIndex] ?? '');
            if ($customerName === '' || preg_match('/^(total|jumlah)/i', $customerName) === 1) {
                continue;
            }

            $balance = $balanceIndex >= 0 ? $this->parseNumber($row[$balanceIndex] ?? null) : 0.0;
            if ($balanceIndex < 0 && $salesIndex >= 0) {
                $balance = $this->parseNumber($row[$salesIndex] ?? null)
                    - ($receivedIndex >= 0 ? $this->parseNumber($row[$receivedIndex] ?? null) : 0.0);
            }

            if ($balance <= 1) {
                continue;
            }

            $invoiceDate = $invoiceDateIndex >= 0 ? $this->parseDate($row[$invoiceDateIndex] ?? null) : null;
            $invoiceDate ??= $dateFallbackIndex >= 0 ? $this->parseDate($row[$dateFallbackIndex] ?? null) : null;
            $ageDays = $invoiceDate !== null ? max(0, $this->daysBetween($invoiceDate, $asOf)) : 0;
            $bucketKey = match (true) {
                $ageDays <= 30 => 'd30',
                $ageDays <= 60 => 'd60',
                default => 'd90',
            };

            $invoiceNo = trim((string) ($invoiceNoIndex >= 0 ? ($row[$invoiceNoIndex] ?? '') : ''));
            if ($invoiceNo === '') {
                $invoiceNo = 'Invoice Tanpa Nomor';
            }

            if (! isset($customers[$customerName])) {
                $customers[$customerName] = [
                    'name' => $customerName,
                    'cnt' => 0,
                    'd30' => 0.0,
                    'd60' => 0.0,
                    'd90' => 0.0,
                    'total' => 0.0,
                    'is_aggregate' => false,
                    'invs' => [],
                ];
            }

            $customers[$customerName]['cnt']++;
            $customers[$customerName][$bucketKey] += $balance;
            $customers[$customerName]['total'] += $balance;
            $customers[$customerName]['invs'][] = [
                'no' => $invoiceNo,
                'tgl' => $invoiceDate?->format('Y-m-d'),
                'age' => $ageDays,
                'saldo' => $balance,
            ];

            $buckets[$bucketKey]['total'] += $balance;
            $buckets[$bucketKey]['inv_cnt']++;
            $buckets[$bucketKey]['parties'][$customerName] ??= ['name' => $customerName, 'cnt' => 0, 'total' => 0.0];
            $buckets[$bucketKey]['parties'][$customerName]['cnt']++;
            $buckets[$bucketKey]['parties'][$customerName]['total'] += $balance;
            $buckets[$bucketKey]['invs'][] = [
                'cust' => $customerName,
                'no' => $invoiceNo,
                'tgl' => $invoiceDate?->format('Y-m-d'),
                'age' => $ageDays,
                'saldo' => $balance,
            ];
        }

        if ($customers === []) {
            return null;
        }

        foreach ($customers as &$customer) {
            usort($customer['invs'], fn (array $a, array $b): int => $b['saldo'] <=> $a['saldo']);
        }
        unset($customer);

        $customers = array_values($customers);
        usort($customers, fn (array $a, array $b): int => $b['total'] <=> $a['total']);

        return [
            'customers' => $customers,
            'buckets' => $this->finalizeBuckets($buckets, 15),
        ];
    }

    /**
     * @param  array<string, array{label: string, color: string}>  $meta
     * @return array<string, array<string, mixed>>
     */
    private function emptyBuckets(array $meta): array
    {
        $buckets = [];

        foreach ($meta as $key => $definition) {
            $buckets[$key] = ['key' => $key] + $definition + [
                'total' => 0.0,
                'inv_cnt' => 0,
                'parties' => [],
                'invs' => [],
            ];
        }

        return $buckets;
    }

    /**
     * @param  array<string, array<string, mixed>>  $buckets
     * @return array<int, array<string, mixed>>
     */
    private function finalizeBuckets(array $buckets, int $topInvoices): array
    {
        $result = [];

        foreach ($buckets as $bucket) {
            $parties = array_values($bucket['parties']);
            usort($parties, fn (array $a, array $b): int => $b['total'] <=> $a['total']);

            $invoices = $bucket['invs'];
            usort($invoices, fn (array $a, array $b): int => $b['saldo'] <=> $a['saldo']);

            $result[] = [
                'key' => $bucket['key'],
                'label' => $bucket['label'],
                'color' => $bucket['color'],
                'total' => $bucket['total'],
                'inv_cnt' => $bucket['inv_cnt'],
                'party_cnt' => count($parties),
                'parties' => array_slice($parties, 0, 8),
                'invs' => array_slice($invoices, 0, $topInvoices),
            ];
        }

        return $result;
    }

    /**
     * @param  array<int, array<int, mixed>>  $rows
     * @param  array<int, string>  $needles
     */
    private function findHeaderRow(array $rows, array $needles): int
    {
        $limit = min(count($rows), 15);

        for ($index = 0; $index < $limit; $index++) {
            $joined = implode(' | ', array_map(
                fn (mixed $cell): string => mb_strtolower(is_scalar($cell) ? (string) $cell : '', 'UTF-8'),
                $rows[$index] ?? [],
            ));

            foreach ($needles as $needle) {
                if (str_contains($joined, $needle)) {
                    return $index;
                }
            }
        }

        return 0;
    }

    /**
     * @param  array<int, mixed>  $row
     * @return array<int, string>
     */
    private function normalizeHeaders(array $row): array
    {
        return array_map(
            fn (mixed $cell): string => mb_strtolower(trim(is_scalar($cell) ? (string) $cell : ''), 'UTF-8'),
            array_values($row),
        );
    }

    /**
     * @param  array<int, string>  $headers
     * @param  array<int, string>  $include
     * @param  array<int, string>  $exclude
     */
    private function findColumnIndex(array $headers, array $include, array $exclude = []): int
    {
        foreach ($headers as $index => $header) {
            foreach ($exclude as $needle) {
                if (str_contains($header, $needle)) {
                    continue 2;
                }
            }

            foreach ($include as $needle) {
                if (str_contains($header, $needle)) {
                    return $index;
                }
            }
        }

        return -1;
    }

    private function cleanText(mixed $value): string
    {
        $text = str_replace("\u{00A0}", ' ', is_scalar($value) ? (string) $value : '');
        $text = preg_replace('/\s+/u', ' ', $text) ?? $text;

        return trim($text);
    }

    private function parseNumber(mixed $value): float
    {
        if (is_int($value) || is_float($value)) {
            return is_finite((float) $value) ? (float) $value : 0.0;
        }

        if ($value === null) {
            return 0.0;
        }

        $text = trim((string) $value);
        $text = preg_replace('/Rp\.?/i', '', $text) ?? $text;
        $text = preg_replace('/\s+/u', '', $text) ?? $text;

        if ($text === '' || $text === '-') {
            return 0.0;
        }

        $negative = str_starts_with($text, '(') && str_ends_with($text, ')');
        if ($negative) {
            $text = substr($text, 1, -1);
        }

        if (str_contains($text, '.') && str_contains($text, ',')) {
            if (strrpos($text, ',') > strrpos($text, '.')) {
                $text = str_replace('.', '', $text);
                $text = str_replace(',', '.', $text);
            } else {
                $text = str_replace(',', '', $text);
            }
        } elseif (str_contains($text, '.') && preg_match('/^-?\d{1,3}(\.\d{3})+$/', $text) === 1) {
            $text = str_replace('.', '', $text);
        } elseif (str_contains($text, ',')) {
            if (preg_match('/^-?\d{1,3}(,\d{3})+$/', $text) === 1) {
                $text = str_replace(',', '', $text);
            } else {
                $text = str_replace(',', '.', $text);
            }
        }

        $number = is_numeric($text) ? (float) $text : 0.0;

        return $negative ? -$number : $number;
    }

    private function parseDate(mixed $value): ?Carbon
    {
        if ($value === null || $value === '') {
            return null;
        }

        $timezone = config('app.timezone');

        if ($value instanceof \DateTimeInterface) {
            return Carbon::instance($value)->setTimezone($timezone)->startOfDay();
        }

        if (is_int($value) || is_float($value)) {
            if ($value > 20000 && $value < 80000) {
                try {
                    return Carbon::instance(ExcelDate::excelToDateTimeObject((float) $value))
                        ->setTimezone($timezone)
                        ->startOfDay();
                } catch (Throwable) {
                    return null;
                }
            }

            return null;
        }

        $text = trim((string) $value);
        if ($text === '') {
            return null;
        }

        if (preg_match('/^(\d{4})[-\/](\d{1,2})[-\/](\d{1,2})/', $text, $matches) === 1) {
            $year = (int) $matches[1];
            $month = (int) $matches[2];
            $day = (int) $matches[3];

            return checkdate($month, $day, $year) ? Carbon::create($year, $month, $day)->startOfDay() : null;
        }

        if (preg_match('/^(\d{1,2})[-\/](\d{1,2})[-\/](\d{2,4})/', $text, $matches) === 1) {
            $year = strlen($matches[3]) === 2 ? 2000 + (int) $matches[3] : (int) $matches[3];
            $month = (int) $matches[2];
            $day = (int) $matches[1];

            return checkdate($month, $day, $year) ? Carbon::create($year, $month, $day)->startOfDay() : null;
        }

        try {
            return Carbon::parse($text)->startOfDay();
        } catch (Throwable) {
            return null;
        }
    }

    private function daysBetween(Carbon $from, Carbon $to): int
    {
        return (int) floor(($to->getTimestamp() - $from->getTimestamp()) / 86400);
    }

    private function normalizeDate(mixed $value): ?string
    {
        if (! is_string($value) || preg_match('/^\d{4}-\d{2}-\d{2}$/', $value) !== 1) {
            return null;
        }

        return $value;
    }
}
