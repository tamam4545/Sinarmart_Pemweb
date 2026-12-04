<?php

namespace App\Http\Controllers;

use App\Models\Barang;
use App\Models\Pengguna;
use App\Models\Transaksi;
use App\Services\KasirPosService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;
use Throwable;

class KasirController extends Controller
{
    public function __construct(
        private readonly KasirPosService $kasirPosService,
    ) {}

    public function index(Request $request): RedirectResponse
    {
        /** @var Pengguna $user */
        $user = $request->user();
        $shift = $this->kasirPosService->getShiftAktifKasir($user);

        if ($shift === null) {
            return redirect()->route('kasir.buka-shift');
        }

        return redirect()->route('kasir.pos');
    }

    public function showBukaShift(Request $request): View|RedirectResponse
    {
        /** @var Pengguna $user */
        $user = $request->user();
        $shiftAktif = $this->kasirPosService->getShiftAktifKasir($user);

        if ($shiftAktif !== null) {
            return redirect()->route('kasir.pos')
                ->with('info', "Anda sudah memiliki shift aktif ({$shiftAktif->kode_shift}).");
        }

        return view('kasir.buka-shift');
    }

    public function storeBukaShift(Request $request): RedirectResponse
    {
        /** @var Pengguna $user */
        $user = $request->user();

        $data = $request->validate([
            'modal_awal' => ['required', 'numeric', 'min:0'],
        ], [
            'modal_awal.min' => 'Modal awal tidak boleh kurang dari 0.',
        ]);

        try {
            $shift = $this->kasirPosService->bukaShift($user, (float) $data['modal_awal']);

            return redirect()->route('kasir.pos')
                ->with('success', "Shift {$shift->kode_shift} berhasil dibuka dengan modal Rp ".number_format($shift->modal_awal, 0, ',', '.').'.');
        } catch (Throwable $e) {
            return redirect()->route('kasir.buka-shift')
                ->withInput()
                ->withErrors(['modal_awal' => $e->getMessage()]);
        }
    }

    public function pos(Request $request): View|RedirectResponse
    {
        /** @var Pengguna $user */
        $user = $request->user();
        $shift = $this->kasirPosService->getShiftAktifKasir($user);

        if ($shift === null) {
            return redirect()->route('kasir.buka-shift')
                ->withErrors(['modal_awal' => 'Silakan buka shift terlebih dahulu sebelum melakukan transaksi.']);
        }

        $barangList = Barang::aktif()->orderBy('kode')->get();
        $transaksiShift = Transaksi::with('details.barang')
            ->where('shift_id', $shift->id)
            ->orderByDesc('id')
            ->get();

        return view('kasir.pos', [
            'shift' => $shift,
            'barangList' => $barangList,
            'transaksiShift' => $transaksiShift,
        ]);
    }

    public function checkout(Request $request): JsonResponse
    {
        /** @var Pengguna $user */
        $user = $request->user();
        $shift = $this->kasirPosService->getShiftAktifKasir($user);

        if ($shift === null) {
            return response()->json([
                'ok' => false,
                'message' => 'Tidak ada shift aktif. Silakan buka shift terlebih dahulu.',
            ], 422);
        }

        $data = $request->validate([
            'kunci_idempoten' => ['nullable', 'string', 'max:100'],
            'metode_bayar' => ['required', 'in:tunai,qris,transfer'],
            'nominal_bayar' => ['required', 'numeric', 'min:0'],
            'referensi_bayar' => ['nullable', 'string', 'max:100'],
            'items' => ['required', 'array', 'min:1'],
            'items.*.kode_barang' => ['required', 'string', 'exists:barang,kode'],
            'items.*.jumlah' => ['required', 'integer', 'min:1'],
        ]);

        try {
            $result = $this->kasirPosService->simpanTransaksi(
                $user,
                $shift,
                $data['items'],
                $data['metode_bayar'],
                (float) $data['nominal_bayar'],
                $data['referensi_bayar'] ?? null,
                $data['kunci_idempoten'] ?? null
            );

            $trx = $result['transaksi'];

            return response()->json([
                'ok' => true,
                'is_duplicate_ignored' => $result['is_duplicate_ignored'],
                'message' => $result['is_duplicate_ignored']
                    ? "Transaksi dengan kunci idempoten sama sudah tercatat ({$trx->no_transaksi}); duplikasi dicegah."
                    : "Transaksi {$trx->no_transaksi} berhasil disimpan.",
                'transaksi' => [
                    'id' => $trx->id,
                    'no_transaksi' => $trx->no_transaksi,
                    'kunci_idempoten' => $trx->kunci_idempoten,
                    'subtotal' => $trx->subtotal,
                    'diskon' => $trx->diskon,
                    'total' => $trx->total,
                    'metode_bayar' => $trx->metode_bayar,
                    'nominal_bayar' => $trx->nominal_bayar,
                    'kembalian' => $trx->kembalian,
                    'struk_url' => route('transaksi.struk', $trx),
                    'download_url' => route('transaksi.struk.download', $trx),
                ],
                'struk_teks' => $this->kasirPosService->formatStrukTeks($trx),
            ]);
        } catch (Throwable $e) {
            return response()->json([
                'ok' => false,
                'message' => $e->getMessage(),
            ], 422);
        }
    }

    public function riwayat(Request $request): View
    {
        /** @var Pengguna $user */
        $user = $request->user();
        $shift = $this->kasirPosService->getShiftAktifKasir($user);

        $transaksiList = Transaksi::with(['shift.kasir', 'details.barang'])
            ->whereHas('shift', static fn ($q) => $q->where('kasir_id', $user->id))
            ->orderByDesc('waktu')
            ->orderByDesc('id')
            ->limit(50)
            ->get();

        return view('kasir.riwayat', [
            'shift' => $shift,
            'transaksiList' => $transaksiList,
        ]);
    }

    public function syncOffline(Request $request): JsonResponse
    {
        /** @var Pengguna $user */
        $user = $request->user();
        $shift = $this->kasirPosService->getShiftAktifKasir($user);

        if ($shift === null) {
            return response()->json([
                'ok' => false,
                'message' => 'Shift kasir belum dibuka untuk melakukan sinkronisasi antrean.',
            ], 422);
        }

        $data = $request->validate([
            'antrean' => ['required', 'array', 'min:1'],
            'antrean.*.kunci_idempoten' => ['required', 'string', 'max:100'],
            'antrean.*.metode_bayar' => ['required', 'in:tunai,qris,transfer'],
            'antrean.*.nominal_bayar' => ['required', 'numeric', 'min:0'],
            'antrean.*.referensi_bayar' => ['nullable', 'string', 'max:100'],
            'antrean.*.items' => ['required', 'array', 'min:1'],
            'antrean.*.items.*.kode_barang' => ['required', 'string', 'exists:barang,kode'],
            'antrean.*.items.*.jumlah' => ['required', 'integer', 'min:1'],
        ]);

        $baru = 0;
        $duplikatDicegah = 0;
        $results = [];

        foreach ($data['antrean'] as $entry) {
            try {
                $res = $this->kasirPosService->simpanTransaksi(
                    $user,
                    $shift,
                    $entry['items'],
                    $entry['metode_bayar'],
                    (float) $entry['nominal_bayar'],
                    $entry['referensi_bayar'] ?? null,
                    $entry['kunci_idempoten'],
                    'TERKIRIM'
                );

                if ($res['is_duplicate_ignored']) {
                    $duplikatDicegah++;
                } else {
                    $baru++;
                }

                $results[] = [
                    'kunci_idempoten' => $entry['kunci_idempoten'],
                    'no_transaksi' => $res['transaksi']->no_transaksi,
                    'duplicate_ignored' => $res['is_duplicate_ignored'],
                    'ok' => true,
                ];
            } catch (Throwable $e) {
                $results[] = [
                    'kunci_idempoten' => $entry['kunci_idempoten'],
                    'ok' => false,
                    'error' => $e->getMessage(),
                ];
            }
        }

        return response()->json([
            'ok' => true,
            'synced_new' => $baru,
            'duplicate_ignored' => $duplikatDicegah,
            'results' => $results,
            'message' => "Sinkronisasi selesai: {$baru} transaksi baru disimpan, {$duplikatDicegah} pengiriman ulang dicegah oleh kunci idempoten.",
        ]);
    }

    public function showTutupShift(Request $request): View|RedirectResponse
    {
        /** @var Pengguna $user */
        $user = $request->user();
        $shift = $this->kasirPosService->getShiftAktifKasir($user);

        if ($shift === null) {
            return redirect()->route('kasir.buka-shift')
                ->withErrors(['modal_awal' => 'Tidak ada shift aktif yang dapat ditutup.']);
        }

        $tunaiAktual = (float) Transaksi::where('shift_id', $shift->id)
            ->where('metode_bayar', 'tunai')
            ->where('status', 'lunas')
            ->sum('total');
        $nonTunaiAktual = (float) Transaksi::where('shift_id', $shift->id)
            ->where('metode_bayar', '<>', 'tunai')
            ->where('status', 'lunas')
            ->sum('total');
        $jumlahTrxAktual = Transaksi::where('shift_id', $shift->id)
            ->where('status', 'lunas')
            ->count();

        $shift->total_tunai = $tunaiAktual;
        $shift->total_nontunai = $nonTunaiAktual;
        $shift->total_transaksi = $jumlahTrxAktual;

        return view('kasir.tutup-shift', [
            'shift' => $shift,
        ]);
    }

    public function storeTutupShift(Request $request): RedirectResponse
    {
        /** @var Pengguna $user */
        $user = $request->user();
        $shift = $this->kasirPosService->getShiftAktifKasir($user);

        if ($shift === null) {
            return redirect()->route('kasir.buka-shift')
                ->withErrors(['modal_awal' => 'Tidak ada shift aktif yang dapat ditutup.']);
        }

        $data = $request->validate([
            'uang_fisik' => ['required', 'numeric', 'min:0'],
            'catatan_klarifikasi' => ['nullable', 'string', 'max:1000'],
        ]);

        try {
            $closed = $this->kasirPosService->tutupShift(
                $user,
                $shift,
                (float) $data['uang_fisik'],
                $data['catatan_klarifikasi'] ?? null
            );

            $selisihText = number_format($closed->selisih ?? 0, 0, ',', '.');

            return redirect()->route('kasir.buka-shift')
                ->with('success', "Shift {$closed->kode_shift} berhasil ditutup dan dikunci! Selisih kas: Rp {$selisihText}.");
        } catch (Throwable $e) {
            return back()->withInput()->withErrors(['uang_fisik' => $e->getMessage()]);
        }
    }
}
