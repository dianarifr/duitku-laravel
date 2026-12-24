<?php

namespace Tests\Feature;

use App\Services\FinancialCycleService;
use Carbon\Carbon;
use Tests\TestCase;

class FinancialCycleServiceTest extends TestCase
{
    public function test_siklus_gaji_normal(): void
    {
        $service = app(FinancialCycleService::class);
        $cycle = $service->resolve(25, Carbon::parse('2026-12-23'));

        $this->assertSame('2026-11-25', $cycle['start']);
        $this->assertSame('2026-12-24', $cycle['end']);
        $this->assertSame('2026-12-25', $cycle['next_payday']);
    }

    public function test_siklus_gaji_payday_31_aman_di_bulan_pendek(): void
    {
        $service = app(FinancialCycleService::class);

        $sebelum = $service->resolve(31, Carbon::parse('2026-02-15'));
        $this->assertSame('2026-01-31', $sebelum['start']);
        $this->assertSame('2026-02-27', $sebelum['end']);
        $this->assertSame('2026-02-28', $sebelum['next_payday']);

        $sesudah = $service->resolve(31, Carbon::parse('2026-02-28'));
        $this->assertSame('2026-02-28', $sesudah['start']);
        $this->assertSame('2026-03-30', $sesudah['end']);
        $this->assertSame('2026-03-31', $sesudah['next_payday']);
    }

    public function test_siklus_gaji_berganti_mengikuti_tanggal_gajian_di_wib(): void
    {
        $this->assertSame('Asia/Jakarta', config('app.timezone'));

        $service = app(FinancialCycleService::class);
        $cycle = $service->resolve(25, Carbon::parse('2026-12-25 05:00:00'));

        $this->assertSame('2026-12-25', $cycle['start']);
        $this->assertSame('2027-01-24', $cycle['end']);
        $this->assertSame('2027-01-25', $cycle['next_payday']);
    }

    public function test_progres_siklus_gaji_memakai_tanggal_wib(): void
    {
        $service = app(FinancialCycleService::class);
        $progress = $service->progress(31, Carbon::parse('2026-12-25 05:00:00'));

        $this->assertSame(25, $progress['days_passed']);
        $this->assertSame(6, $progress['days_left']);
        $this->assertSame(31, $progress['total_days']);
        $this->assertEqualsWithDelta(80.645, $progress['progress'], 0.01);
        $this->assertSame('31 Des', $progress['end_label']);
        $this->assertSame('25 Des', $progress['today_label']);
    }
}
