<?php

namespace App\Http\Controllers;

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

class PemasokPortalController extends Controller
{
    public function __construct(
        private readonly PengadaanService $pengadaanService,
    ) {}

    public function index(Request $request): View
    {
        /** @var Pengguna $user */
        $user = $request->user();

        $pemasokId = $user->peran === 'pemilik' && $request->filled('pemasok_id')
            ? (int) $request->query('pemasok_id')
            : (int) ($user->pemasok_id ?? 1);

        $pemasok = Pemasok::findOrFail($pemasokId);
        $semuaPemasok = $user->peran === 'pemilik' ? Pemasok::orderBy('id')->get() : collect([$pemasok]);

        $poList = PurchaseOrder::with(['details.barang', 'pembuat'])
            ->where('pemasok_id', $pemasok->id)
            ->orderByDesc('id')
            ->get();

        $penerimaanList = Penerimaan::with(['purchaseOrder', 'details.barang', 'verifikator'])
            ->where('pemasok_id', $pemasok->id)
            ->orderByDesc('id')
            ->get();

        $returPemasokList = ReturPemasok::with(['penerimaan', 'barang'])
            ->where('pemasok_id', $pemasok->id)
            ->orderByDesc('id')
            ->get();

        $totalUtangBelumLunas = (float) $penerimaanList
            ->where('status_bayar', 'utang')
            ->where('status_lunas_utang', 'belum_lunas')
            ->sum('total_tagihan');

        return view('pemasok.portal', [
            'pemasok' => $pemasok,
            'semuaPemasok' => $semuaPemasok,
            'poList' => $poList,
            'penerimaanList' => $penerimaanList,
            'returPemasokList' => $returPemasokList,
            'totalUtangBelumLunas' => $totalUtangBelumLunas,
        ]);
    }

    public function konfirmasiPenggantian(Request $request, ReturPemasok $returPemasok): RedirectResponse
    {
        /** @var Pengguna $user */
        $user = $request->user();

        try {
            $this->pengadaanService->konfirmasiPenggantianPemasok($user, $returPemasok);

            return redirect()->route('pemasok.portal')
                ->with('success', "Klaim retur {$returPemasok->no_retur_pemasok} berhasil dikonfirmasi 'selesai_diganti'.");
        } catch (Throwable $e) {
            return back()->withErrors(['klaim' => $e->getMessage()]);
        }
    }
}
