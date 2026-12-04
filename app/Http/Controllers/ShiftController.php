<?php

namespace App\Http\Controllers;

use App\Models\Pengguna;
use App\Models\Shift;
use App\Services\AuditService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Illuminate\View\View;

class ShiftController extends Controller
{
    public function __construct(
        private readonly AuditService $auditService,
    ) {}

    public function index(Request $request): View
    {
        $periode = (string) $request->query('periode', 'semua');

        $query = Shift::with(['kasir', 'transaksi' => static fn ($q) => $q->orderBy('waktu')])
            ->orderByDesc('waktu_buka')
            ->orderByDesc('id');

        if ($periode === 'harian') {
            $query->whereDate('waktu_buka', today());
        } elseif ($periode === 'mingguan') {
            $query->where('waktu_buka', '>=', now()->subDays(6)->startOfDay());
        } elseif ($periode === 'bulanan') {
            $query->whereYear('waktu_buka', now()->year)
                ->whereMonth('waktu_buka', now()->month);
        }

        $shifts = $query->get();

        $ringkasan = [
            'total_shift' => $shifts->count(),
            'total_modal' => (float) $shifts->sum('modal_awal'),
            'total_tunai' => (float) $shifts->sum('total_tunai'),
            'total_nontunai' => (float) $shifts->sum('total_nontunai'),
            'akumulasi_selisih' => (float) $shifts->whereNotNull('selisih')->sum('selisih'),
        ];

        return view('shift.index', [
            'shifts' => $shifts,
            'periode' => $periode,
            'ringkasan' => $ringkasan,
        ]);
    }

    public function updateKlarifikasi(Request $request, Shift $shift): RedirectResponse
    {
        /** @var Pengguna $user */
        $user = $request->user();

        $data = $request->validate([
            'catatan_klarifikasi' => ['required', 'string', 'min:3', 'max:1000'],
        ]);

        $lama = $shift->catatan_klarifikasi;
        $shift->catatan_klarifikasi = trim($data['catatan_klarifikasi']);
        $shift->save();

        $this->auditService->catat(
            $user,
            'shift',
            'KLARIFIKASI_SHIFT',
            $lama,
            $shift->catatan_klarifikasi,
            "Klarifikasi pemilik pada shift {$shift->kode_shift}"
        );

        return redirect()->route('shift.index')
            ->with('success', "Catatan klarifikasi untuk shift {$shift->kode_shift} berhasil disimpan.");
    }

    public function exportRekap(Request $request): Response
    {
        $shifts = Shift::with('kasir')->orderByDesc('waktu_buka')->get();

        $lines = [
            '========================================================================',
            '  REKAPITULASI TUTUP SHIFT KASIR - TOKO SINAR MART',
            '  Dicetak: '.now()->format('d/m/Y H:i:s'),
            '========================================================================',
        ];

        foreach ($shifts as $s) {
            $lines[] = sprintf(
                'Shift %s | Kasir: %s | Buka: %s | Tutup: %s',
                $s->kode_shift ?? ('#'.$s->id),
                $s->kasir?->nama ?? '-',
                $s->waktu_buka?->format('d/m/Y H:i') ?? '-',
                $s->waktu_tutup?->format('d/m/Y H:i') ?? 'Masih Buka'
            );
            $lines[] = sprintf(
                '  Modal: Rp %s | Tunai: Rp %s | Non-Tunai: Rp %s | Seharusnya: Rp %s | Fisik: %s | Selisih: %s | Terkunci: %s',
                number_format($s->modal_awal, 0, ',', '.'),
                number_format($s->total_tunai, 0, ',', '.'),
                number_format($s->total_nontunai, 0, ',', '.'),
                number_format($s->uangSeharusnya(), 0, ',', '.'),
                $s->uang_fisik !== null ? 'Rp '.number_format($s->uang_fisik, 0, ',', '.') : '-',
                $s->selisih !== null ? 'Rp '.number_format($s->selisih, 0, ',', '.') : '-',
                $s->terkunci ? 'Ya' : 'Tidak'
            );
            if ($s->catatan_klarifikasi) {
                $lines[] = '  Catatan Klarifikasi: '.$s->catatan_klarifikasi;
            }
            $lines[] = '------------------------------------------------------------------------';
        }

        return response(implode("\n", $lines)."\n", 200, [
            'Content-Type' => 'text/plain; charset=UTF-8',
            'Content-Disposition' => 'attachment; filename="REKAP_SHIFT_SINARMART_'.now()->format('Ymd_His').'.txt"',
        ]);
    }
}
