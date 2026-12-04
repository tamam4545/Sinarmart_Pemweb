<?php

namespace App\Services;

use App\Models\Barang;
use App\Models\Penerimaan;
use App\Models\Pengguna;
use App\Models\Retur;
use App\Models\Shift;
use App\Models\Transaksi;
use Carbon\Carbon;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use InvalidArgumentException;
use RuntimeException;

class LaporanService
{
    public function __construct(
        private readonly AuditService $auditService,
    ) {}

    /**
     * @return array<string, mixed>
     */
    public function ringkasanDashboard(string $periode = 'semua'): array
    {
        $trxQuery = Transaksi::with(['details.barang', 'shift.kasir'])
            ->where('status', 'lunas')
            ->orderByDesc('waktu');

        $this->terapkanFilterPeriode($trxQuery, 'waktu', $periode);
        $transaksiValid = $trxQuery->get();

        $totalOmzet = (float) $transaksiValid->sum('total');
        $jumlahTransaksi = $transaksiValid->count();

        $komposisiMetode = [
            'tunai' => (float) $transaksiValid->where('metode_bayar', 'tunai')->sum('total'),
            'qris' => (float) $transaksiValid->where('metode_bayar', 'qris')->sum('total'),
            'transfer' => (float) $transaksiValid->where('metode_bayar', 'transfer')->sum('total'),
        ];

        $labaPerProduk = $this->hitungLabaPerProduk($transaksiValid);
        $labaKotorProduk = (float) collect($labaPerProduk)->sum('laba_kotor');

        $returRusakQuery = Retur::where('status', 'disetujui')->where('layak_jual', false);
        $this->terapkanFilterPeriode($returRusakQuery, 'tanggal', $periode);
        $kerugianRetur = (float) $returRusakQuery->sum('biaya_kerusakan');

        $labaKotorBersih = $labaKotorProduk - $kerugianRetur;

        $hariIniTransaksi = Transaksi::where('status', 'lunas')
            ->whereDate('waktu', Carbon::today())
            ->get();

        $stokMenipis = Barang::stokMenipis()->orderBy('stok')->get();
        $penerimaanMenunggu = Penerimaan::with(['pemasok', 'details.barang'])
            ->where('status_verifikasi', 'menunggu')
            ->orderByDesc('id')
            ->get();
        $returMenunggu = Retur::with(['barang', 'transaksi'])
            ->where('status', 'menunggu')
            ->orderByDesc('id')
            ->get();
        $duplikatCount = Transaksi::where('status', 'diduga_duplikat')->count();
        $kandidatDuplikat = $this->deteksiKandidatDuplikat(
            Transaksi::with(['details.barang', 'shift.kasir'])->orderByDesc('waktu')->get()
        );

        return [
            'periode' => $periode,
            'total_omzet' => $totalOmzet,
            'jumlah_transaksi' => $jumlahTransaksi,
            'laba_kotor_produk' => $labaKotorProduk,
            'kerugian_retur' => $kerugianRetur,
            'laba_kotor_bersih' => $labaKotorBersih,
            'penjualan_hari_ini' => (float) $hariIniTransaksi->sum('total'),
            'transaksi_hari_ini' => $hariIniTransaksi->count(),
            'komposisi_metode' => $komposisiMetode,
            'laba_per_produk' => $labaPerProduk,
            'barang_terlaris' => array_slice($labaPerProduk, 0, 5),
            'stok_menipis' => $stokMenipis,
            'penerimaan_menunggu' => $penerimaanMenunggu,
            'retur_menunggu' => $returMenunggu,
            'jumlah_duplikat' => $duplikatCount,
            'jumlah_kandidat_duplikat' => count($kandidatDuplikat),
            'utang_belum_lunas' => (float) Penerimaan::where('status_bayar', 'utang')
                ->where('status_lunas_utang', 'belum_lunas')
                ->sum('total_tagihan'),
        ];
    }

    /**
     * @param  Collection<int, Transaksi>  $transaksiList
     * @return array<int, array<string, mixed>>
     */
    public function hitungLabaPerProduk(Collection $transaksiList): array
    {
        $map = [];

        foreach ($transaksiList as $trx) {
            $rasioDiskon = ($trx->subtotal > 0 && $trx->diskon > 0)
                ? ($trx->total / $trx->subtotal)
                : 1.0;

            foreach ($trx->details as $detail) {
                $kode = $detail->kode_barang;
                $barang = $detail->barang;

                if (! isset($map[$kode])) {
                    $map[$kode] = [
                        'kode' => $kode,
                        'nama' => $barang?->nama ?? $kode,
                        'kategori' => $barang?->kategori ?? '-',
                        'qty_terjual' => 0,
                        'harga_beli' => $detail->harga_beli,
                        'harga_jual' => $detail->harga_satuan,
                        'margin_unit' => $detail->harga_satuan - $detail->harga_beli,
                        'total_omzet' => 0.0,
                        'total_modal' => 0.0,
                        'laba_kotor' => 0.0,
                    ];
                }

                $omzetItem = $detail->subtotal() * $rasioDiskon;
                $modalItem = $detail->harga_beli * $detail->jumlah;

                $map[$kode]['qty_terjual'] += $detail->jumlah;
                $map[$kode]['total_omzet'] += $omzetItem;
                $map[$kode]['total_modal'] += $modalItem;
                $map[$kode]['laba_kotor'] += ($omzetItem - $modalItem);
            }
        }

        $rows = array_values($map);
        usort($rows, static fn (array $a, array $b): int => $b['qty_terjual'] <=> $a['qty_terjual']);

        return $rows;
    }

    /**
     * Mendeteksi transaksi lunas yang diduga duplikat (rincian/total sama, waktu berdekatan <= 5 menit, kasir sama, atau tanpa kunci idempoten).
     *
     * @param  Collection<int, Transaksi>  $transaksiList
     * @return array<int, string> Daftar ID transaksi yang direkomendasikan ditinjau
     */
    public function deteksiKandidatDuplikat(Collection $transaksiList): array
    {
        $kandidat = [];
        $items = $transaksiList->values();

        for ($i = 0; $i < $items->count(); $i++) {
            $a = $items[$i];
            if ($a->status !== 'lunas') {
                continue;
            }

            for ($j = $i + 1; $j < $items->count(); $j++) {
                $b = $items[$j];
                if ($b->status !== 'lunas') {
                    continue;
                }

                $sameTotal = abs($a->total - $b->total) < 0.01;
                $sameCashier = $a->shift?->kasir_id === $b->shift?->kasir_id;
                $closeTime = abs($a->waktu->diffInSeconds($b->waktu)) <= 300;
                $sameItems = $this->signatureItem($a) === $this->signatureItem($b);

                if ($sameTotal && $sameCashier && $closeTime && $sameItems) {
                    if ($a->kunci_idempoten === null) {
                        $kandidat[$a->id] = "Mirip dengan {$b->no_transaksi} (selisih <= 5 menit, tanpa kunci idempoten)";
                    } elseif ($b->kunci_idempoten === null) {
                        $kandidat[$b->id] = "Mirip dengan {$a->no_transaksi} (selisih <= 5 menit, tanpa kunci idempoten)";
                    } else {
                        $newer = $a->id > $b->id ? $a : $b;
                        $older = $a->id > $b->id ? $b : $a;
                        $kandidat[$newer->id] = "Rincian & total identik dengan {$older->no_transaksi} dalam <= 5 menit";
                    }
                }
            }
        }

        return $kandidat;
    }

    public function tandaiDidugaDuplikat(Pengguna $pemilik, Transaksi $transaksi, string $alasan): Transaksi
    {
        if (! $pemilik->hasRole('pemilik')) {
            throw new RuntimeException('Hanya Pemilik yang dapat menandai transaksi sebagai diduga duplikat.');
        }

        $alasanClean = trim($alasan);
        if ($alasanClean === '') {
            throw new InvalidArgumentException('Alasan penandaan transaksi diduga duplikat wajib diisi.');
        }

        if ($transaksi->status === 'diduga_duplikat') {
            throw new RuntimeException("Transaksi {$transaksi->no_transaksi} sudah berstatus diduga duplikat.");
        }

        return DB::transaction(function () use ($pemilik, $transaksi, $alasanClean): Transaksi {
            $locked = Transaksi::lockForUpdate()->findOrFail($transaksi->id);
            $statusLama = $locked->status;
            $locked->status = 'diduga_duplikat';
            $locked->save();

            // Re-sync ringkasan shift agar omzet tunai/non-tunai di shift mengecualikan transaksi duplikat
            $shift = Shift::lockForUpdate()->find($locked->shift_id);
            if ($shift !== null) {
                $shift->total_tunai = (float) Transaksi::where('shift_id', $shift->id)
                    ->where('metode_bayar', 'tunai')
                    ->where('status', 'lunas')
                    ->sum('total');
                $shift->total_nontunai = (float) Transaksi::where('shift_id', $shift->id)
                    ->where('metode_bayar', '<>', 'tunai')
                    ->where('status', 'lunas')
                    ->sum('total');
                $shift->total_transaksi = Transaksi::where('shift_id', $shift->id)
                    ->where('status', 'lunas')
                    ->count();
                if ($shift->terkunci && $shift->uang_fisik !== null) {
                    $shift->selisih = $shift->uang_fisik - ($shift->modal_awal + $shift->total_tunai);
                }
                $shift->save();
            }

            $this->auditService->catat(
                $pemilik,
                'transaksi',
                'TANDAI_DUPLIKAT',
                $statusLama,
                'diduga_duplikat',
                "{$locked->no_transaksi}: {$alasanClean}"
            );

            return $locked;
        });
    }

    private function signatureItem(Transaksi $trx): string
    {
        return $trx->details
            ->sortBy('kode_barang')
            ->map(static fn ($d): string => $d->kode_barang.':'.$d->jumlah)
            ->implode('|');
    }

    private function terapkanFilterPeriode(mixed $query, string $column, string $periode): void
    {
        match ($periode) {
            'harian' => $query->whereDate($column, Carbon::today()),
            'mingguan' => $query->where($column, '>=', Carbon::now()->subDays(6)->startOfDay()),
            'bulanan' => $query->whereYear($column, Carbon::now()->year)
                ->whereMonth($column, Carbon::now()->month),
            default => null,
        };
    }
}
