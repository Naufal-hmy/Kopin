<?php

namespace App\Services;

use Carbon\Carbon;

class PinjamanCalculator
{
    /**
     * Menghitung simulasi pinjaman bunga flat dan jadwal angsuran dengan pembulatan ke rupiah.
     * Angsuran terakhir menyerap sisa pembulatan agar total tepat sama dengan total_kewajiban.
     */
    public function hitung(
        int $pokokRupiah,
        string $bungaBulananPersen,
        int $tenorBulan,
        int $biayaAdminRupiah = 0,
        ?Carbon $tanggalMulai = null
    ): array {
        $basis = $tanggalMulai ? $tanggalMulai->copy() : now();

        // Konversi persen desimal (mis. "1.0000") ke basis 1/10000 persen agar perhitungan integer presisi.
        $bungaScaled = $this->parseScaledPercent($bungaBulananPersen);
        $numerator = $pokokRupiah * $bungaScaled * $tenorBulan;
        $totalBunga = intdiv($numerator + 500000, 1000000);
        $totalKewajiban = $pokokRupiah + $totalBunga + $biayaAdminRupiah;

        $pokokDasar = intdiv($pokokRupiah, $tenorBulan);
        $bungaDasar = intdiv($totalBunga, $tenorBulan);

        $sisaPokok = $pokokRupiah;
        $sisaBunga = $totalBunga;
        $jadwal = [];

        for ($ke = 1; $ke <= $tenorBulan; $ke++) {
            $isLast = $ke === $tenorBulan;
            $pokokBulan = $isLast ? $sisaPokok : $pokokDasar;
            $bungaBulan = $isLast ? $sisaBunga : $bungaDasar;
            $adminBulan = $ke === 1 ? $biayaAdminRupiah : 0;

            $sisaPokok -= $pokokBulan;
            $sisaBunga -= $bungaBulan;

            $totalTagihan = $pokokBulan + $bungaBulan + $adminBulan;

            $jadwal[] = [
                'angsuran_ke' => $ke,
                'jatuh_tempo' => $basis->copy()->addMonthsNoOverflow($ke)->toDateString(),
                'pokok' => $this->formatRupiahDesimal($pokokBulan),
                'bunga' => $this->formatRupiahDesimal($bungaBulan),
                'denda' => '0.00',
                'total_tagihan' => $this->formatRupiahDesimal($totalTagihan),
            ];
        }

        return [
            'nominal_pokok' => $this->formatRupiahDesimal($pokokRupiah),
            'bunga_bulanan' => number_format($bungaScaled / 10000, 4, '.', ''),
            'tenor_bulan' => $tenorBulan,
            'total_bunga' => $this->formatRupiahDesimal($totalBunga),
            'biaya_admin' => $this->formatRupiahDesimal($biayaAdminRupiah),
            'total_kewajiban' => $this->formatRupiahDesimal($totalKewajiban),
            'angsuran_per_bulan_estimasi' => $jadwal[0]['total_tagihan'] ?? '0.00',
            'jadwal' => $jadwal,
        ];
    }

    private function parseScaledPercent(string $persen): int
    {
        $clean = trim($persen);
        [$whole, $frac] = array_pad(explode('.', $clean, 2), 2, '0');
        $frac4 = substr(str_pad($frac, 4, '0'), 0, 4);

        return ((int) $whole * 10000) + (int) $frac4;
    }

    private function formatRupiahDesimal(int $rupiah): string
    {
        return $rupiah . '.00';
    }
}
