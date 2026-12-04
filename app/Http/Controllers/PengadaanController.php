<?php

namespace App\Http\Controllers;

use App\Models\Barang;
use App\Models\Pemasok;
use App\Models\Penerimaan;
use App\Models\Pengguna;
use App\Models\PurchaseOrder;
use App\Models\ReturPemasok;
use App\Services\PengadaanService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;
use Throwable;

class PengadaanController extends Controller
{
    public function __construct(
        private readonly PengadaanService $pengadaanService,
    ) {}

    public function index(Request $request): View
    {
        $tab = (string) $request->query('tab', 'penerimaan');

        $pemasokList = Pemasok::orderBy('id')->get();
        $barangList = Barang::aktif()->orderBy('kode')->get();
        $stokMenipis = Barang::stokMenipis()->orderBy('stok')->get();
        $poList = PurchaseOrder::with(['pemasok', 'pembuat', 'details.barang'])
            ->orderByDesc('id')
            ->get();
        $poTerbuka = $poList->whereNotIn('status', ['Selesai', 'Dibatalkan'])->values();
        $penerimaanList = Penerimaan::with(['pemasok', 'purchaseOrder', 'pembuat', 'verifikator', 'details.barang'])
            ->orderByDesc('id')
            ->get();
        $returPemasokList = ReturPemasok::with(['penerimaan', 'pemasok', 'barang', 'verifikator'])
            ->orderByDesc('id')
            ->get();
        $totalUtangBelumLunas = (float) $penerimaanList
            ->where('status_bayar', 'utang')
            ->where('status_lunas_utang', 'belum_lunas')
            ->sum('total_tagihan');

        return view('pengadaan.index', [
            'tab' => $tab,
            'pemasokList' => $pemasokList,
            'barangList' => $barangList,
            'stokMenipis' => $stokMenipis,
            'poList' => $poList,
            'poTerbuka' => $poTerbuka,
            'penerimaanList' => $penerimaanList,
            'returPemasokList' => $returPemasokList,
            'totalUtangBelumLunas' => $totalUtangBelumLunas,
        ]);
    }

    public function storePo(Request $request): RedirectResponse
    {
        /** @var Pengguna $user */
        $user = $request->user();

        $data = $request->validate([
            'pemasok_id' => ['required', 'integer', 'exists:pemasok,id'],
            'catatan' => ['nullable', 'string', 'max:500'],
            'items' => ['required', 'array', 'min:1'],
            'items.*.kode_barang' => ['required', 'string', 'exists:barang,kode'],
            'items.*.jumlah_pesan' => ['required', 'integer', 'min:1'],
            'items.*.harga_beli_satuan' => ['required', 'numeric', 'min:0'],
        ]);

        try {
            $po = $this->pengadaanService->buatPurchaseOrder(
                $user,
                (int) $data['pemasok_id'],
                $data['items'],
                $data['catatan'] ?? null
            );

            return redirect()->route('pengadaan.index', ['tab' => 'po'])
                ->with('success', "Purchase Order {$po->no_po} berhasil diterbitkan.");
        } catch (Throwable $e) {
            return back()->withInput()->withErrors(['po' => $e->getMessage()]);
        }
    }

    public function storePenerimaan(Request $request): RedirectResponse
    {
        /** @var Pengguna $user */
        $user = $request->user();

        $data = $request->validate([
            'no_faktur' => ['required', 'string', 'max:50'],
            'po_id' => ['nullable', 'integer', 'exists:purchase_order,id'],
            'pemasok_id' => ['required', 'integer', 'exists:pemasok,id'],
            'tanggal' => ['required', 'date'],
            'status_bayar' => ['required', 'in:tunai,utang'],
            'jatuh_tempo' => ['nullable', 'date'],
            'catatan_penerimaan' => ['nullable', 'string', 'max:500'],
            'items' => ['required', 'array', 'min:1'],
            'items.*.kode_barang' => ['required', 'string', 'exists:barang,kode'],
            'items.*.jumlah_faktur' => ['required', 'integer', 'min:1'],
            'items.*.jumlah_baik' => ['required', 'integer', 'min:0'],
            'items.*.jumlah_rusak' => ['required', 'integer', 'min:0'],
            'items.*.catatan' => ['nullable', 'string', 'max:255'],
        ]);

        try {
            $pb = $this->pengadaanService->catatPenerimaan(
                $user,
                $data['no_faktur'],
                (int) $data['pemasok_id'],
                isset($data['po_id']) ? (int) $data['po_id'] : null,
                $data['tanggal'],
                $data['status_bayar'],
                $data['jatuh_tempo'] ?? null,
                $data['catatan_penerimaan'] ?? null,
                $data['items']
            );

            return redirect()->route('pengadaan.index', ['tab' => 'verifikasi'])
                ->with('success', "Penerimaan {$pb->no_faktur} dicatat (Menunggu Verifikasi Pemilik). Stok jual belum bertambah.");
        } catch (Throwable $e) {
            return back()->withInput()->withErrors(['penerimaan' => $e->getMessage()]);
        }
    }

    public function verifikasiPenerimaan(Request $request, Penerimaan $penerimaan): RedirectResponse
    {
        /** @var Pengguna $user */
        $user = $request->user();

        $data = $request->validate([
            'keputusan' => ['required', 'in:setuju,tolak'],
            'alasan' => ['nullable', 'string', 'max:255'],
        ]);

        try {
            $setuju = $data['keputusan'] === 'setuju';
            $this->pengadaanService->verifikasiPenerimaan($user, $penerimaan, $setuju, $data['alasan'] ?? null);

            $pesan = $setuju
                ? "Penerimaan {$penerimaan->no_faktur} disetujui! Stok jual bertambah sesuai jumlah kondisi baik dan barang rusak tercatat pada klaim retur pemasok."
                : "Penerimaan {$penerimaan->no_faktur} ditolak.";

            return redirect()->route('pengadaan.index', ['tab' => 'verifikasi'])
                ->with('success', $pesan);
        } catch (Throwable $e) {
            return back()->withErrors(['verifikasi' => $e->getMessage()]);
        }
    }

    public function lunasiUtang(Request $request, Penerimaan $penerimaan): RedirectResponse
    {
        /** @var Pengguna $user */
        $user = $request->user();

        try {
            $this->pengadaanService->lunasiUtang($user, $penerimaan);

            return redirect()->route('pengadaan.index', ['tab' => 'utang'])
                ->with('success', "Utang faktur {$penerimaan->no_faktur} berhasil ditandai LUNAS.");
        } catch (Throwable $e) {
            return back()->withErrors(['utang' => $e->getMessage()]);
        }
    }
}
