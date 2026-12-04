<?php

namespace App\Http\Controllers;

use App\Models\Pengguna;
use App\Models\Transaksi;
use App\Services\KasirPosService;
use App\Services\LaporanService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Illuminate\View\View;
use Throwable;

class TransaksiController extends Controller
{
    public function __construct(
        private readonly LaporanService $laporanService,
        private readonly KasirPosService $kasirPosService,
    ) {}

    public function index(Request $request): View
    {
        $statusFilter = (string) $request->query('status', 'semua');

        $query = Transaksi::with(['shift.kasir', 'details.barang'])
            ->orderByDesc('waktu')
            ->orderByDesc('id');

        if (in_array($statusFilter, ['lunas', 'diduga_duplikat'], true)) {
            $query->where('status', $statusFilter);
        }

        $transaksiList = $query->get();
        $kandidatDuplikat = $this->laporanService->deteksiKandidatDuplikat(
            Transaksi::with(['shift.kasir', 'details'])->orderByDesc('waktu')->get()
        );

        return view('transaksi.index', [
            'transaksiList' => $transaksiList,
            'kandidatDuplikat' => $kandidatDuplikat,
            'statusFilter' => $statusFilter,
        ]);
    }

    public function tandaiDuplikat(Request $request, Transaksi $transaksi): RedirectResponse
    {
        /** @var Pengguna $user */
        $user = $request->user();

        $data = $request->validate([
            'alasan' => ['required', 'string', 'min:3', 'max:500'],
        ], [
            'alasan.required' => 'Alasan wajib diisi saat menandai transaksi sebagai diduga duplikat.',
        ]);

        try {
            $this->laporanService->tandaiDidugaDuplikat($user, $transaksi, $data['alasan']);

            return redirect()->route('transaksi.index')
                ->with('success', "Transaksi {$transaksi->no_transaksi} berhasil ditandai 'diduga_duplikat' dan dicatat di Jejak Perubahan.");
        } catch (Throwable $e) {
            return back()->withErrors(['duplikat' => $e->getMessage()]);
        }
    }

    public function showStruk(Transaksi $transaksi): View
    {
        $transaksi->load(['details.barang', 'shift.kasir']);
        $teksStruk = $this->kasirPosService->formatStrukTeks($transaksi);

        return view('transaksi.struk', [
            'transaksi' => $transaksi,
            'teksStruk' => $teksStruk,
        ]);
    }

    public function downloadStruk(Transaksi $transaksi): Response
    {
        $teksStruk = $this->kasirPosService->formatStrukTeks($transaksi);

        return response($teksStruk, 200, [
            'Content-Type' => 'text/plain; charset=UTF-8',
            'Content-Disposition' => 'attachment; filename="'.$transaksi->no_transaksi.'.txt"',
        ]);
    }
}
