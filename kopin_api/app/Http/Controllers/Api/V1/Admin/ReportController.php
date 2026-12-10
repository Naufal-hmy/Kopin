<?php

namespace App\Http\Controllers\Api\V1\Admin;

use App\Enums\KasArah;
use App\Enums\MembershipStatus;
use App\Enums\PinjamanPengajuanStatus;
use App\Enums\PinjamanStatus;
use App\Enums\SimpananStatus;
use App\Enums\SimpananTipe;
use App\Enums\StatusPesanan;
use App\Http\Controllers\Controller;
use App\Http\Resources\Api\V1\AnggotaResource;
use App\Models\Anggota;
use App\Models\KasTransaksi;
use App\Models\LogAktivitas;
use App\Models\Penjualan;
use App\Models\Pinjaman;
use App\Models\Produk;
use App\Models\Simpanan;
use App\Support\ApiResponse;
use Barryvdh\DomPDF\Facade\Pdf;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class ReportController extends Controller
{
    public function members(Request $request): JsonResponse
    {
        $perPage = min((int) $request->input('per_page', 15), 50);

        $paginator = Anggota::query()
            ->with('user:id,nama,email,no_telepon,status')
            ->when($request->filled('status'), fn ($q) => $q->where('status_keanggotaan', $request->input('status')))
            ->orderByDesc('id')
            ->paginate($perPage);

        return ApiResponse::success(
            AnggotaResource::collection($paginator->items()),
            'Daftar anggota berhasil diambil.',
            200,
            [
                'current_page' => $paginator->currentPage(),
                'per_page' => $paginator->perPage(),
                'total' => $paginator->total(),
                'last_page' => $paginator->lastPage(),
            ]
        );
    }

    public function summary(): JsonResponse
    {
        $totalAnggotaAktif = Anggota::where('status_keanggotaan', MembershipStatus::ACTIVE->value)->count();
        $pendaftaranPending = Anggota::where('status_keanggotaan', MembershipStatus::PENDING->value)->count();

        $totalSetor = (float) Simpanan::where('status', SimpananStatus::POSTED->value)
            ->where('tipe_transaksi', SimpananTipe::SETOR->value)
            ->sum('nominal');
        $totalReversal = (float) Simpanan::where('status', SimpananStatus::POSTED->value)
            ->where('tipe_transaksi', SimpananTipe::REVERSAL->value)
            ->sum('nominal');

        $pinjamanAktif = Pinjaman::whereIn('status_pinjaman', [
            PinjamanStatus::ACTIVE->value,
            PinjamanStatus::OVERDUE->value,
        ])->count();
        $pinjamanPending = Pinjaman::where('status_pengajuan', PinjamanPengajuanStatus::SUBMITTED->value)->count();

        $totalPenjualan = (float) Penjualan::where('status_pesanan', '!=', StatusPesanan::CANCELLED->value)->sum('total');
        $kasMasuk = (float) KasTransaksi::where('arah', KasArah::IN->value)->sum('nominal');
        $kasKeluar = (float) KasTransaksi::where('arah', KasArah::OUT->value)->sum('nominal');
        $produkStokMenipis = Produk::whereColumn('stok_saat_ini', '<=', 'stok_minimum')->count();

        return ApiResponse::success([
            'anggota_aktif' => $totalAnggotaAktif,
            'pendaftaran_pending' => $pendaftaranPending,
            'total_simpanan' => number_format($totalSetor - $totalReversal, 2, '.', ''),
            'pinjaman_aktif' => $pinjamanAktif,
            'pinjaman_pending' => $pinjamanPending,
            'total_penjualan' => number_format($totalPenjualan, 2, '.', ''),
            'kas_bersih' => number_format($kasMasuk - $kasKeluar, 2, '.', ''),
            'produk_stok_menipis' => $produkStokMenipis,
        ], 'Ringkasan dashboard berhasil diambil.');
    }

    public function savings(): JsonResponse
    {
        $rows = Simpanan::query()
            ->join('jenis_simpanan', 'jenis_simpanan.id', '=', 'simpanan.jenis_simpanan_id')
            ->where('simpanan.status', SimpananStatus::POSTED->value)
            ->selectRaw("
                jenis_simpanan.kode,
                jenis_simpanan.nama,
                COUNT(*) as jumlah_transaksi,
                COALESCE(SUM(CASE WHEN simpanan.tipe_transaksi = 'SETOR' THEN simpanan.nominal ELSE -simpanan.nominal END), 0) as total_saldo
            ")
            ->groupBy('jenis_simpanan.kode', 'jenis_simpanan.nama')
            ->get();

        return ApiResponse::success($rows, 'Laporan simpanan berhasil diambil.');
    }

    public function loans(): JsonResponse
    {
        $rows = Pinjaman::query()
            ->selectRaw('status_pengajuan, status_pinjaman, COUNT(*) as jumlah, COALESCE(SUM(nominal_pokok), 0) as total_pokok')
            ->groupBy('status_pengajuan', 'status_pinjaman')
            ->get();

        return ApiResponse::success($rows, 'Laporan pinjaman berhasil diambil.');
    }

    public function sales(): JsonResponse
    {
        $rows = Penjualan::query()
            ->selectRaw('status_pesanan, COUNT(*) as jumlah_pesanan, COALESCE(SUM(total), 0) as total_penjualan')
            ->groupBy('status_pesanan')
            ->get();

        return ApiResponse::success($rows, 'Laporan penjualan berhasil diambil.');
    }

    public function stock(): JsonResponse
    {
        $produk = Produk::with('kategori:id,nama')
            ->orderBy('stok_saat_ini')
            ->get(['id', 'kategori_produk_id', 'sku', 'nama', 'stok_saat_ini', 'stok_minimum', 'satuan', 'status']);

        return ApiResponse::success($produk, 'Laporan stok produk berhasil diambil.');
    }

    public function auditLogs(Request $request): JsonResponse
    {
        $perPage = min((int) $request->input('per_page', 20), 50);

        $paginator = LogAktivitas::with('user:id,nama,email')
            ->orderByDesc('id')
            ->paginate($perPage);

        return ApiResponse::success(
            $paginator->items(),
            'Log aktivitas berhasil diambil.',
            200,
            [
                'current_page' => $paginator->currentPage(),
                'per_page' => $paginator->perPage(),
                'total' => $paginator->total(),
                'last_page' => $paginator->lastPage(),
            ]
        );
    }

    public function exportPdf(string $type): Response
    {
        $dicetakPada = now()->timezone('Asia/Jakarta')->format('d M Y, H:i');

        switch ($type) {
            case 'savings':
                $judul = 'Laporan Simpanan';
                $headers = ['Kode', 'Nama Simpanan', 'Jumlah Transaksi', 'Total Saldo (Rp)'];
                $rows = Simpanan::query()
                    ->join('jenis_simpanan', 'jenis_simpanan.id', '=', 'simpanan.jenis_simpanan_id')
                    ->where('simpanan.status', SimpananStatus::POSTED->value)
                    ->selectRaw("jenis_simpanan.kode, jenis_simpanan.nama, COUNT(*) as jml, COALESCE(SUM(CASE WHEN simpanan.tipe_transaksi = 'SETOR' THEN simpanan.nominal ELSE -simpanan.nominal END), 0) as saldo")
                    ->groupBy('jenis_simpanan.kode', 'jenis_simpanan.nama')
                    ->get()
                    ->map(fn ($r) => [$r->kode, $r->nama, $r->jml, number_format((float) $r->saldo, 0, ',', '.')])
                    ->all();
                break;

            case 'loans':
                $judul = 'Laporan Pinjaman';
                $headers = ['Status Pengajuan', 'Status Pinjaman', 'Jumlah', 'Total Pokok (Rp)'];
                $rows = Pinjaman::query()
                    ->selectRaw('status_pengajuan, status_pinjaman, COUNT(*) as jumlah, COALESCE(SUM(nominal_pokok), 0) as total_pokok')
                    ->groupBy('status_pengajuan', 'status_pinjaman')
                    ->get()
                    ->map(fn ($r) => [
                        $r->status_pengajuan?->value ?? $r->status_pengajuan,
                        $r->status_pinjaman?->value ?? '-',
                        $r->jumlah,
                        number_format((float) $r->total_pokok, 0, ',', '.'),
                    ])
                    ->all();
                break;

            case 'sales':
                $judul = 'Laporan Penjualan';
                $headers = ['Status Pesanan', 'Jumlah Pesanan', 'Total Penjualan (Rp)'];
                $rows = Penjualan::query()
                    ->selectRaw('status_pesanan, COUNT(*) as jumlah_pesanan, COALESCE(SUM(total), 0) as total_penjualan')
                    ->groupBy('status_pesanan')
                    ->get()
                    ->map(fn ($r) => [
                        $r->status_pesanan?->value ?? $r->status_pesanan,
                        $r->jumlah_pesanan,
                        number_format((float) $r->total_penjualan, 0, ',', '.'),
                    ])
                    ->all();
                break;

            case 'stock':
                $judul = 'Laporan Stok Produk';
                $headers = ['SKU', 'Nama Produk', 'Stok Saat Ini', 'Stok Minimum', 'Satuan'];
                $rows = Produk::orderBy('stok_saat_ini')
                    ->get()
                    ->map(fn ($p) => [$p->sku, $p->nama, $p->stok_saat_ini, $p->stok_minimum, $p->satuan])
                    ->all();
                break;

            default:
                return ApiResponse::error('Jenis laporan PDF tidak ditemukan.', 404);
        }

        $pdf = Pdf::loadView('reports.summary_pdf', compact('judul', 'dicetakPada', 'headers', 'rows'));

        return $pdf->download("laporan-{$type}.pdf");
    }
}
