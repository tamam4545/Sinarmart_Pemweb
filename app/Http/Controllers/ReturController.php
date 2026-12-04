<?php

namespace App\Http\Controllers;

use App\Models\Pengguna;
use App\Models\Retur;
use App\Models\Transaksi;
use App\Services\ReturService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;
use Throwable;

class ReturController extends Controller
{
    public function __construct(
        private readonly ReturService $returService,
    ) {}

    public function index(): View
    {
        $returList = Retur::with(['transaksi.shift.kasir', 'barang', 'pembuat', 'penyetuju'])
            ->orderByDesc('id')
            ->get();

        $totalBiayaKerusakan = (float) $returList
            ->where('status', 'disetujui')
            ->where('layak_jual', false)
            ->sum('biaya_kerusakan');

        $transaksiTerbaru = Transaksi::where('status', 'lunas')
            ->orderByDesc('waktu')
            ->limit(10)
            ->get(['id', 'no_transaksi', 'waktu', 'total']);

        return view('retur.index', [
            'returList' => $returList,
            'totalBiayaKerusakan' => $totalBiayaKerusakan,
            'transaksiTerbaru' => $transaksiTerbaru,
        ]);
    }

    public function cekStruk(Request $request): JsonResponse
    {
        $no = trim((string) $request->query('no_transaksi', ''));
        if ($no === '') {
            return response()->json(['found' => false, 'message' => 'Masukkan nomor transaksi terlebih dahulu.'], 422);
        }

        $trx = Transaksi::with('details.barang', 'shift.kasir')
            ->where('no_transaksi', $no)
            ->first();

        if ($trx === null) {
            return response()->json(['found' => false, 'message' => "Struk '{$no}' tidak ditemukan."], 404);
        }

        $selisihJam = $trx->waktu->diffInHours(now(), false);
        $masihBerlaku = $selisihJam <= 48;

        return response()->json([
            'found' => true,
            'no_transaksi' => $trx->no_transaksi,
            'waktu' => $trx->waktu->format('d/m/Y H:i'),
            'kasir' => $trx->shift?->kasir?->nama ?? '-',
            'status' => $trx->status,
            'selisih_hari' => (int) floor(max(0, $selisihJam) / 24),
            'masih_berlaku' => $masihBerlaku,
            'items' => $trx->details->map(static fn ($d): array => [
                'kode_barang' => $d->kode_barang,
                'nama' => $d->barang?->nama ?? $d->kode_barang,
                'jumlah' => $d->jumlah,
                'harga_satuan' => $d->harga_satuan,
            ])->values(),
        ]);
    }

    public function store(Request $request): RedirectResponse
    {
        /** @var Pengguna $user */
        $user = $request->user();

        $data = $request->validate([
            'no_transaksi' => ['required', 'string', 'max:50'],
            'kode_barang' => ['required', 'string', 'max:20'],
            'jumlah' => ['required', 'integer', 'min:1'],
            'tindakan' => ['required', 'in:uang_kembali,tukar_barang'],
            'alasan' => ['required', 'string', 'min:3', 'max:500'],
            'layak_jual' => ['nullable', 'boolean'],
        ]);

        try {
            $retur = $this->returService->ajukanRetur(
                $user,
                $data['no_transaksi'],
                $data['kode_barang'],
                (int) $data['jumlah'],
                $data['alasan'],
                $data['tindakan'],
                $request->boolean('layak_jual')
            );

            return redirect()->route('retur.index')
                ->with('success', "Pengajuan retur {$retur->no_retur} berhasil dicatat (Menunggu persetujuan Pemilik).");
        } catch (Throwable $e) {
            return back()->withInput()->withErrors(['retur' => $e->getMessage()]);
        }
    }

    public function verifikasi(Request $request, Retur $retur): RedirectResponse
    {
        /** @var Pengguna $user */
        $user = $request->user();

        $data = $request->validate([
            'keputusan' => ['required', 'in:setuju,tolak'],
            'catatan_verifikasi' => ['nullable', 'string', 'max:500'],
        ]);

        try {
            $setuju = $data['keputusan'] === 'setuju';
            $this->returService->verifikasiRetur($user, $retur, $setuju, $data['catatan_verifikasi'] ?? null);

            $msg = $setuju
                ? "Retur {$retur->no_retur} disetujui. Stok & kerugian kerusakan telah diperbarui sesuai kondisi barang."
                : "Retur {$retur->no_retur} ditolak.";

            return redirect()->route('retur.index')->with('success', $msg);
        } catch (Throwable $e) {
            return back()->withErrors(['verifikasi' => $e->getMessage()]);
        }
    }
}
