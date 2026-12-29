<?php

namespace Tests\Feature;

use App\Models\AgingBucket;
use App\Models\Customer;
use App\Models\Vendor;
use App\Services\DashboardPayloadService;
use App\Services\DashboardSnapshot;
use Database\Seeders\DashboardSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class DashboardPageTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        $this->seed(DashboardSeeder::class);
    }

    public function test_dashboard_page_renders_with_embedded_payload(): void
    {
        $response = $this->get('/');

        $response->assertOk();
        $response->assertSee('San Medical Centre');
        $response->assertSee('Financial Executive Dashboard');
        $response->assertSee('Laba Rugi');
        $response->assertSee('Proyeksi Cashflow');
        $response->assertSee('Aging Hutang');
        $response->assertSee('Aging Piutang');
        $response->assertSee('window.DASHBOARD_DATA', false);
        $response->assertSee('window.DASHBOARD_CONFIG', false);
        $response->assertSee('exportApUrl', false);
        $response->assertSee('exportArUrl', false);
        $response->assertSee('importUrl', false);
    }

    public function test_seeded_payload_matches_snapshot_dataset(): void
    {
        $snapshot = app(DashboardSnapshot::class)->data();
        $payload = app(DashboardPayloadService::class)->build();

        $this->assertFalse($payload['excel_loaded']);
        $this->assertNull($payload['excel_file_name']);
        unset($payload['excel_loaded'], $payload['excel_file_name']);

        foreach (['ap_vendors', 'ar_customers'] as $listKey) {
            foreach ($payload[$listKey] as &$row) {
                unset($row['is_aggregate']);
            }
            unset($row);
        }

        $this->assertSame(
            $this->normalize($snapshot),
            $this->normalize($payload),
        );
    }

    public function test_seeded_aging_tables_flag_aggregate_rows_and_counts(): void
    {
        $this->assertTrue(Vendor::query()->where('name', 'like', 'Vendor Lainnya%')->value('is_aggregate'));
        $this->assertTrue(Customer::query()->where('name', 'like', 'Penjamin Lainnya%')->value('is_aggregate'));

        $this->assertSame(5, AgingBucket::query()->where('type', 'ap')->count());
        $this->assertSame(3, AgingBucket::query()->where('type', 'ar')->count());

        $apTotal = (float) AgingBucket::query()->where('type', 'ap')->sum('total');
        $this->assertEqualsWithDelta(1829324188.0, $apTotal, 0.01);
    }

    /**
     * Recursively round floats so decimal casts compare exactly with the snapshot.
     */
    private function normalize(mixed $value): mixed
    {
        if (is_array($value)) {
            $normalized = [];

            foreach ($value as $key => $item) {
                $normalized[$key] = $this->normalize($item);
            }

            return $normalized;
        }

        if (is_int($value) || is_float($value)) {
            return round((float) $value, 2);
        }

        return $value;
    }
}
