<?php

namespace App\Http\Controllers;

use App\Models\JejakPerubahan;
use App\Services\LaporanService;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Illuminate\View\View;

class PemilikDashboardController extends Controller
{
    public function __construct(
        private readonly LaporanService $laporanService,
    ) {}

    public function dashboard(Request $request): View
    {
        $periode = (string) $request->query('periode', 'semua');
        if (! in_array($periode, ['semua', 'harian', 'mingguan', 'bulanan'], true)) {
            $periode = 'semua';
        }

        $ringkasan = $this->laporanService->ringkasanDashboard($periode);

        return view('pemilik.dashboard', [
            'ringkasan' => $ringkasan,
            'periode' => $periode,
        ]);
    }

    public function exportLaporan(Request $request): Response
    {
        $periode = (string) $request->query('periode', 'semua');
        if (! in_array($periode, ['semua', 'harian', 'mingguan', 'bulanan'], true)) {
            $periode = 'semua';
        }

        $ringkasan = $this->laporanService->ringkasanDashboard($periode);
        $user = $request->user();

        $lines = [
            '========================================================================',
            '  LAPORAN PENJUALAN & LABA KOTOR PER PRODUK - TOKO SINAR MART',
            '  Periode: '.strtoupper($periode).' | Pemilik: '.($user?->nama ?? 'Pemilik'),
            '  Dicetak: '.now()->format('d/m/Y H:i:s'),
            '========================================================================',
            'Total Omzet        : Rp '.number_format($ringkasan['total_omzet'], 0, ',', '.'),
            'Laba Kotor Produk  : Rp '.number_format($ringkasan['laba_kotor_produk'], 0, ',', '.'),
            'Kerugian Retur     : Rp '.number_format($ringkasan['kerugian_retur'], 0, ',', '.'),
            'Estimasi Laba Akhir: Rp '.number_format($ringkasan['laba_kotor_bersih'], 0, ',', '.'),
            'Jumlah Transaksi   : '.$ringkasan['jumlah_transaksi'].' transaksi',
            sprintf(
                'Metode Bayar       : Tunai Rp %s | QRIS Rp %s | Transfer Rp %s',
                number_format($ringkasan['komposisi_metode']['tunai'], 0, ',', '.'),
                number_format($ringkasan['komposisi_metode']['qris'], 0, ',', '.'),
                number_format($ringkasan['komposisi_metode']['transfer'], 0, ',', '.')
            ),
            '',
            sprintf('%-8s %-24s %5s %13s %13s %13s', 'Kode', 'Nama Produk', 'Qty', 'Omzet', 'Modal', 'Laba Kotor'),
            '------------------------------------------------------------------------',
        ];

        foreach ($ringkasan['laba_per_produk'] as $row) {
            $lines[] = sprintf(
                '%-8s %-24s %5d %13s %13s %13s',
                $row['kode'],
                mb_substr($row['nama'], 0, 24),
                $row['qty_terjual'],
                number_format($row['total_omzet'], 0, ',', '.'),
                number_format($row['total_modal'], 0, ',', '.'),
                number_format($row['laba_kotor'], 0, ',', '.')
            );
        }

        $filename = 'LAPORAN_SINARMART_'.strtoupper($periode).'_'.now()->format('Ymd_His').'.txt';

        return response(implode("\n", $lines)."\n", 200, [
            'Content-Type' => 'text/plain; charset=UTF-8',
            'Content-Disposition' => 'attachment; filename="'.$filename.'"',
        ]);
    }

    public function jejakPerubahan(Request $request): View
    {
        $tabel = (string) $request->query('tabel', '');
        $query = JejakPerubahan::with('pengguna')->orderByDesc('waktu')->orderByDesc('id');

        if ($tabel !== '') {
            $query->where('tabel', $tabel);
        }

        $logs = $query->paginate(25)->withQueryString();
        $tabelList = JejakPerubahan::select('tabel')->distinct()->pluck('tabel');

        return view('pemilik.jejak-perubahan', [
            'logs' => $logs,
            'tabelList' => $tabelList,
            'selectedTabel' => $tabel,
        ]);
    }
}
