<?php

namespace Tests\Unit;

use App\Services\PinjamanCalculator;
use Carbon\Carbon;
use PHPUnit\Framework\TestCase;

class PinjamanCalculatorTest extends TestCase
{
    public function test_hitung_bunga_flat_dan_sisa_pembulatan_di_angsuran_terakhir(): void
    {
        $calc = new PinjamanCalculator();

        // Pokok 1.000.000, bunga 1%/bulan, tenor 3 bulan => bunga = 30.000, total = 1.030.000
        $hasil = $calc->hitung(1000000, '1.0000', 3, 0, Carbon::parse('2026-01-31'));

        $this->assertSame('30000.00', $hasil['total_bunga']);
        $this->assertSame('1030000.00', $hasil['total_kewajiban']);
        $this->assertCount(3, $hasil['jadwal']);

        // 1.000.000 / 3 = 333.333,33 => angsuran 1 & 2 = 333.333, angsuran 3 = 333.334
        $this->assertSame('333333.00', $hasil['jadwal'][0]['pokok']);
        $this->assertSame('333334.00', $hasil['jadwal'][2]['pokok']);

        // Total seluruh jadwal tepat sama dengan total_kewajiban
        $sumTagihan = array_sum(array_map(fn ($j) => (int) round((float) $j['total_tagihan']), $hasil['jadwal']));
        $this->assertSame(1030000, $sumTagihan);

        // Jatuh tempo addMonthsNoOverflow dari 31 Januari 2026 -> 28 Februari 2026
        $this->assertSame('2026-02-28', $hasil['jadwal'][0]['jatuh_tempo']);
        $this->assertSame('2026-03-31', $hasil['jadwal'][1]['jatuh_tempo']);
        $this->assertSame('2026-04-30', $hasil['jadwal'][2]['jatuh_tempo']);
    }
}
