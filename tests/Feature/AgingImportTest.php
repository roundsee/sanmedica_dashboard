<?php

namespace Tests\Feature;

use App\Models\AgingBucket;
use App\Models\Customer;
use App\Models\DashboardSetting;
use App\Models\Vendor;
use Database\Seeders\DashboardSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use PhpOffice\PhpSpreadsheet\Shared\Date as ExcelDate;
use PhpOffice\PhpSpreadsheet\Spreadsheet;
use PhpOffice\PhpSpreadsheet\Writer\Xlsx;
use Tests\TestCase;

class AgingImportTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        $this->seed(DashboardSeeder::class);
    }

    public function test_import_excel_replaces_aging_tables_and_flags_excel_loaded(): void
    {
        $file = $this->makeWorkbook('GABUNGAN_AGING_V6.xlsx', [
            'BUKU_MUTASI_HUTANG' => [
                ['No Faktur', 'Vendor Supplier', 'Tanggal', 'Jatuh Tempo', 'Saldo Hutang'],
                ['F-001', 'Apotek Sehat', '2026-10-15', '2026-11-14', '1.000.000'],
                ['F-002', 'Apotek Sehat', '2026-11-20', '2026-12-20', 500000],
                ['F-003', 'PT Alkes', '2026-08-01', '2026-08-31', 250000],
                ['F-004', 'PT Alkes', '2026-09-15', ExcelDate::PHPToExcel(new \DateTime('2026-10-15')), 100000],
                ['F-005', 'PT Alkes', '2026-11-01', '2026-12-01', 0],
                ['', 'TOTAL', '', '', 1850000],
            ],
            'BUKU_MUTASI_PIUTANG' => [
                ['No Invoice', 'Nama Asuransi', 'Tgl Invoice', 'Saldo Piutang'],
                ['INV-1', 'Asuransi A', '2026-11-15', 400000],
                ['INV-2', 'Asuransi A', '2026-10-01', 200000],
                ['INV-3', 'Asuransi B', '2026-08-20', 'Rp 300.000'],
                ['INV-4', 'Asuransi B', '2026-11-29', 50000],
                ['', 'TOTAL', '', 950000],
            ],
        ]);

        $response = $this->postJson(route('aging.import'), ['file' => $file]);

        $response->assertOk();
        $response->assertJsonPath('payload.excel_loaded', true);
        $response->assertJsonPath('payload.excel_file_name', 'GABUNGAN_AGING_V6.xlsx');
        $response->assertJsonPath('payload.ap_vendor_total_count', 2);
        $response->assertJsonPath('payload.ar_cust_total_count', 2);

        $settings = DashboardSetting::query()->firstOrFail();
        $this->assertTrue($settings->excel_loaded);
        $this->assertSame('GABUNGAN_AGING_V6.xlsx', $settings->excel_file_name);
        $this->assertSame(2, $settings->ap_vendor_total_count);
        $this->assertSame(2, $settings->ar_customer_total_count);

        // Vendors sorted by total desc
        $vendors = Vendor::query()->orderBy('sort_order')->get();
        $this->assertCount(2, $vendors);
        $this->assertSame('Apotek Sehat', $vendors[0]->name);
        $this->assertEqualsWithDelta(1500000, (float) $vendors[0]->total_amount, 0.01);
        $this->assertEqualsWithDelta(500000, (float) $vendors[0]->current_amount, 0.01);
        $this->assertEqualsWithDelta(1000000, (float) $vendors[0]->days_30, 0.01);
        $this->assertFalse($vendors[0]->is_aggregate);
        $this->assertSame('PT Alkes', $vendors[1]->name);
        $this->assertEqualsWithDelta(250000, (float) $vendors[1]->days_over_90, 0.01);
        $this->assertEqualsWithDelta(100000, (float) $vendors[1]->days_60, 0.01);

        $apPayload = $response->json('payload.ap_buckets');
        $apByKey = collect($apPayload)->keyBy('key');
        $this->assertEqualsWithDelta(1850000, $apByKey['cur']['total'] + $apByKey['d30']['total'] + $apByKey['d60']['total'] + $apByKey['d90']['total'] + $apByKey['d90p']['total'], 0.01);
        $this->assertEqualsWithDelta(500000, $apByKey['cur']['total'], 0.01);
        $this->assertEqualsWithDelta(1000000, $apByKey['d30']['total'], 0.01);
        $this->assertEqualsWithDelta(100000, $apByKey['d60']['total'], 0.01);
        $this->assertEqualsWithDelta(250000, $apByKey['d90p']['total'], 0.01);
        $this->assertSame(1, $apByKey['cur']['vendor_cnt']);

        // AR buckets: d30 450k, d60 200k, d90 300k
        $arPayload = collect($response->json('payload.ar_buckets'))->keyBy('key');
        $this->assertEqualsWithDelta(450000, $arPayload['d30']['total'], 0.01);
        $this->assertEqualsWithDelta(200000, $arPayload['d60']['total'], 0.01);
        $this->assertEqualsWithDelta(300000, $arPayload['d90']['total'], 0.01);

        $customers = Customer::query()->orderBy('sort_order')->get();
        $this->assertSame(['Asuransi A', 'Asuransi B'], $customers->pluck('name')->all());
        $this->assertEqualsWithDelta(600000, (float) $customers[0]->total_amount, 0.01);
        $this->assertSame(5, AgingBucket::query()->where('type', 'ap')->count());
    }

    public function test_reset_restores_default_aging_snapshot(): void
    {
        $file = $this->makeWorkbook('partial.xlsx', [
            'BUKU_MUTASI_HUTANG' => [
                ['No Faktur', 'Vendor Supplier', 'Tanggal', 'Jatuh Tempo', 'Saldo Hutang'],
                ['F-001', 'Apotek Sehat', '2026-11-20', '2026-12-20', 500000],
            ],
        ]);

        $this->postJson(route('aging.import'), ['file' => $file])->assertOk();
        $this->assertSame(1, Vendor::query()->count());
        $this->assertSame(1, DashboardSetting::query()->value('ap_vendor_total_count'));

        $response = $this->deleteJson(route('aging.reset'));

        $response->assertOk();
        $response->assertJsonPath('payload.excel_loaded', false);
        $response->assertJsonPath('payload.excel_file_name', null);
        $response->assertJsonPath('payload.ap_vendor_total_count', 32);
        $response->assertJsonPath('payload.ar_cust_total_count', 105);
        $response->assertJsonCount(5, 'payload.ap_buckets');
        $this->assertTrue(Vendor::query()->where('name', 'like', 'Vendor Lainnya%')->value('is_aggregate'));
        $this->assertEqualsWithDelta(1829324188.0, (float) AgingBucket::query()->where('type', 'ap')->sum('total'), 0.01);
    }

    public function test_import_rejects_workbook_without_known_sheets(): void
    {
        $file = $this->makeWorkbook('unknown.xlsx', [
            'Sheet1' => [
                ['A', 'B'],
                [1, 2],
            ],
        ]);

        $response = $this->postJson(route('aging.import'), ['file' => $file]);

        $response->assertStatus(422);
        $response->assertJsonValidationErrors('file');
        $this->assertFalse(DashboardSetting::query()->value('excel_loaded'));
    }

    public function test_import_requires_file(): void
    {
        $this->postJson(route('aging.import'), [])->assertStatus(422)->assertJsonValidationErrors('file');
    }

    /**
     * @param  array<string, array<int, array<int, mixed>>>  $sheets
     */
    private function makeWorkbook(string $filename, array $sheets): UploadedFile
    {
        $spreadsheet = new Spreadsheet;
        $spreadsheet->removeSheetByIndex(0);

        foreach ($sheets as $title => $rows) {
            $sheet = $spreadsheet->createSheet();
            $sheet->setTitle($title);
            $sheet->fromArray($rows, null, 'A1', true);
        }

        $path = tempnam(sys_get_temp_dir(), 'sanmedica-xlsx-');
        (new Xlsx($spreadsheet))->save($path);
        $spreadsheet->disconnectWorksheets();

        return new UploadedFile(
            $path,
            $filename,
            'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet',
            null,
            true,
        );
    }
}
