<?php

namespace Tests\Feature;

use App\Models\Vendor;
use App\Services\DashboardSnapshot;
use Database\Seeders\DashboardSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class AgingExportTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        $this->seed(DashboardSeeder::class);
    }

    public function test_export_payables_csv(): void
    {
        $response = $this->get('/aging/export/ap');

        $response->assertOk();
        $response->assertDownload('Aging_Hutang_San_Medical_Centre.csv');

        $content = $response->streamedContent();
        $this->assertStringStartsWith("\u{FEFF}", $content);
        $this->assertStringContainsString('"Vendor","Faktur","Belum JT","1-30 Hari","31-60 Hari","61-90 Hari",">90 Hari","Total Hutang"', $content);

        $firstVendor = Vendor::query()->orderBy('sort_order')->firstOrFail();
        $this->assertStringContainsString('"'.$firstVendor->name.'"', $content);

        $lines = array_filter(explode("\n", trim($content)));
        $this->assertCount(Vendor::query()->count() + 1, $lines);
    }

    public function test_export_receivables_csv_includes_bpjs_only_when_requested(): void
    {
        $snapshot = app(DashboardSnapshot::class)->data();

        $withoutBpjs = $this->get('/aging/export/ar')->streamedContent();
        $this->assertStringNotContainsString('BPJS Kesehatan (Billing Nov 2026)', $withoutBpjs);

        $response = $this->get('/aging/export/ar?bpjs=1');
        $response->assertOk();
        $response->assertDownload('Aging_Piutang_San_Medical_Centre.csv');

        $withBpjs = $response->streamedContent();
        $arrayData = array_map(
            fn (string $line): array => str_getcsv($line, ',', '"', '\\'),
            array_values(array_filter(explode("\n", trim($withBpjs)))),
        );

        $this->assertSame('BPJS Kesehatan (Billing Nov 2026)', $arrayData[1][0]);
        $this->assertEqualsWithDelta((float) $snapshot['bpjs_nov_receivable'], (float) $arrayData[1][2], 0.01);
    }
}
