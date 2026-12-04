<?php

namespace App\Services;

use App\Models\Barang;
use App\Models\DetailPenerimaan;
use App\Models\DetailPurchaseOrder;
use App\Models\Pemasok;
use App\Models\Penerimaan;
use App\Models\Pengguna;
use App\Models\PurchaseOrder;
use App\Models\ReturPemasok;
use Illuminate\Support\Facades\DB;
use InvalidArgumentException;
use RuntimeException;

class PengadaanService
{
    public function __construct(
        private readonly AuditService $auditService,
    ) {}

    /**
     * @param  array<int, array{kode_barang: string, jumlah_pesan: int, harga_beli_satuan: float}>  $items
     */
    public function buatPurchaseOrder(Pengguna $pembuat, int $pemasokId, array $items, ?string $catatan = null): PurchaseOrder
    {
        if (! $pembuat->hasRole('admin_gudang', 'pemilik')) {
            throw new RuntimeException('Hanya Admin Gudang atau Pemilik yang dapat menerbitkan Purchase Order.');
        }

        if (empty($items)) {
            throw new InvalidArgumentException('Minimal harus ada 1 barang pada Purchase Order.');
        }

        $pemasok = Pemasok::findOrFail($pemasokId);

        return DB::transaction(function () use ($pembuat, $pemasok, $items, $catatan): PurchaseOrder {
            $today = now()->format('Ymd');
            $prefix = "PO-{$today}-";
            $countToday = PurchaseOrder::where('no_po', 'like', $prefix.'%')->count();
            $noPo = sprintf('%s%04d', $prefix, $countToday + 1);

            $totalEstimasi = 0.0;
            foreach ($items as $item) {
                $totalEstimasi += ((int) $item['jumlah_pesan']) * ((float) $item['harga_beli_satuan']);
            }

            $po = PurchaseOrder::create([
                'no_po' => $noPo,
                'pemasok_id' => $pemasok->id,
                'tanggal' => now()->toDateString(),
                'status' => 'Menunggu Penerimaan',
                'catatan' => $catatan,
                'total_estimasi' => $totalEstimasi,
                'dibuat_oleh' => $pembuat->id,
            ]);

            foreach ($items as $item) {
                DetailPurchaseOrder::create([
                    'po_id' => $po->id,
                    'kode_barang' => strtoupper(trim((string) $item['kode_barang'])),
                    'jumlah_pesan' => (int) $item['jumlah_pesan'],
                    'harga_beli_satuan' => (float) $item['harga_beli_satuan'],
                ]);
            }

            $this->auditService->catat(
                $pembuat,
                'purchase_order',
                'BUAT_PO',
                null,
                "no_po={$noPo};pemasok={$pemasok->nama};estimasi={$totalEstimasi}",
                $catatan
            );

            return $po->load(['pemasok', 'details.barang']);
        });
    }

    /**
     * Mencatat penerimaan barang masuk. Stok jual BELUM bertambah sampai Pemilik memverifikasi.
     *
     * @param  array<int, array{kode_barang: string, jumlah_faktur: int, jumlah_baik: int, jumlah_rusak: int, catatan?: string|null}>  $items
     */
    public function catatPenerimaan(
        Pengguna $pembuat,
        string $noFaktur,
        int $pemasokId,
        ?int $poId,
        string $tanggal,
        string $statusBayar,
        ?string $jatuhTempo,
        ?string $catatanUmum,
        array $items
    ): Penerimaan {
        if (! $pembuat->hasRole('admin_gudang', 'pemilik')) {
            throw new RuntimeException('Hanya Admin Gudang atau Pemilik yang dapat mencatat penerimaan barang.');
        }

        if (empty($items)) {
            throw new InvalidArgumentException('Minimal harus ada 1 item barang pada penerimaan.');
        }

        $noFakturClean = trim($noFaktur);
        if (Penerimaan::where('no_faktur', $noFakturClean)->exists()) {
            throw new InvalidArgumentException("Nomor faktur '{$noFakturClean}' sudah pernah dicatat.");
        }

        $pemasok = Pemasok::findOrFail($pemasokId);

        foreach ($items as $item) {
            $faktur = (int) $item['jumlah_faktur'];
            $baik = (int) $item['jumlah_baik'];
            $rusak = (int) $item['jumlah_rusak'];

            if ($faktur <= 0 || $baik < 0 || $rusak < 0) {
                throw new InvalidArgumentException('Jumlah faktur harus > 0 dan jumlah baik/rusak tidak boleh negatif.');
            }
            if (($baik + $rusak) !== $faktur) {
                throw new InvalidArgumentException("Jumlah baik ({$baik}) + rusak ({$rusak}) harus sama dengan jumlah faktur ({$faktur}) untuk barang {$item['kode_barang']}.");
            }
        }

        return DB::transaction(function () use (
            $pembuat,
            $noFakturClean,
            $pemasok,
            $poId,
            $tanggal,
            $statusBayar,
            $jatuhTempo,
            $catatanUmum,
            $items
        ): Penerimaan {
            $totalTagihan = 0.0;
            foreach ($items as $item) {
                $barang = Barang::findOrFail(strtoupper(trim((string) $item['kode_barang'])));
                $totalTagihan += ((int) $item['jumlah_faktur']) * $barang->harga_beli;
            }

            $isUtang = $statusBayar === 'utang';
            $resolvedJatuhTempo = $isUtang
                ? ($jatuhTempo ?: now()->addDays($pemasok->tempo_default_hari ?: 30)->toDateString())
                : null;

            $penerimaan = Penerimaan::create([
                'no_faktur' => $noFakturClean,
                'po_id' => $poId ?: null,
                'pemasok_id' => $pemasok->id,
                'tanggal' => $tanggal,
                'status_verifikasi' => 'menunggu',
                'status_bayar' => $statusBayar,
                'jatuh_tempo' => $resolvedJatuhTempo,
                'total_tagihan' => $totalTagihan,
                'status_lunas_utang' => $isUtang ? 'belum_lunas' : 'lunas',
                'tanggal_lunas' => $isUtang ? null : $tanggal,
                'catatan_penerimaan' => $catatanUmum,
                'dibuat_oleh' => $pembuat->id,
                'diverifikasi_oleh' => null,
            ]);

            foreach ($items as $item) {
                DetailPenerimaan::create([
                    'penerimaan_id' => $penerimaan->id,
                    'kode_barang' => strtoupper(trim((string) $item['kode_barang'])),
                    'jumlah_faktur' => (int) $item['jumlah_faktur'],
                    'jumlah_baik' => (int) $item['jumlah_baik'],
                    'jumlah_rusak' => (int) $item['jumlah_rusak'],
                    'catatan' => $item['catatan'] ?? null,
                ]);
            }

            $this->auditService->catat(
                $pembuat,
                'penerimaan',
                'CATAT_PENERIMAAN',
                null,
                "faktur={$noFakturClean};status=menunggu;total={$totalTagihan}",
                $catatanUmum
            );

            return $penerimaan->load(['pemasok', 'details.barang']);
        });
    }

    /**
     * Verifikasi penerimaan barang oleh Pemilik.
     * Hanya jumlah_baik yang menambah stok jual; jumlah_rusak dicatat sebagai ReturPemasok & kerugian.
     */
    public function verifikasiPenerimaan(Pengguna $pemilik, Penerimaan $penerimaan, bool $setuju, ?string $alasan = null): Penerimaan
    {
        if (! $pemilik->hasRole('pemilik')) {
            throw new RuntimeException('Hanya Pemilik yang berhak memverifikasi penerimaan barang.');
        }

        return DB::transaction(function () use ($pemilik, $penerimaan, $setuju, $alasan): Penerimaan {
            $locked = Penerimaan::with('details.barang')->lockForUpdate()->findOrFail($penerimaan->id);

            if ($locked->status_verifikasi !== 'menunggu') {
                throw new RuntimeException("Penerimaan {$locked->no_faktur} sudah diverifikasi sebelumnya ({$locked->status_verifikasi}).");
            }

            if ($setuju) {
                foreach ($locked->details as $detail) {
                    $barang = Barang::lockForUpdate()->findOrFail($detail->kode_barang);
                    $stokLama = $barang->stok;

                    if ($detail->jumlah_baik > 0) {
                        $barang->stok = $stokLama + $detail->jumlah_baik;
                        $barang->save();
                    }

                    $this->auditService->catat(
                        $pemilik,
                        'barang',
                        'VERIFIKASI_PENERIMAAN',
                        (string) $stokLama,
                        (string) $barang->stok,
                        sprintf(
                            'Faktur %s disetujui (+%d %s baik, %d rusak%s)',
                            $locked->no_faktur,
                            $detail->jumlah_baik,
                            $barang->kode,
                            $detail->jumlah_rusak,
                            $alasan ? " - {$alasan}" : ''
                        )
                    );

                    if ($detail->jumlah_rusak > 0) {
                        $noReturPemasok = sprintf(
                            'RTP-%s-%03d-%d',
                            now()->format('Ymd'),
                            $locked->id,
                            $detail->id
                        );

                        ReturPemasok::create([
                            'no_retur_pemasok' => $noReturPemasok,
                            'penerimaan_id' => $locked->id,
                            'pemasok_id' => $locked->pemasok_id,
                            'kode_barang' => $barang->kode,
                            'jumlah_rusak' => $detail->jumlah_rusak,
                            'catatan' => $detail->catatan ?: 'Barang rusak saat penerimaan',
                            'status_klaim' => 'klaim_retur',
                            'tanggal' => now(),
                            'diverifikasi_oleh' => $pemilik->id,
                        ]);
                    }
                }

                $locked->status_verifikasi = 'disetujui';
                $locked->diverifikasi_oleh = $pemilik->id;
                $locked->save();

                if ($locked->po_id !== null) {
                    PurchaseOrder::where('id', $locked->po_id)->update(['status' => 'Selesai']);
                }
            } else {
                $locked->status_verifikasi = 'ditolak';
                $locked->diverifikasi_oleh = $pemilik->id;
                $locked->save();

                $this->auditService->catat(
                    $pemilik,
                    'penerimaan',
                    'TOLAK_PENERIMAAN',
                    'menunggu',
                    'ditolak',
                    $alasan ?: "Faktur {$locked->no_faktur} ditolak pemilik"
                );
            }

            return $locked->fresh(['pemasok', 'details.barang', 'verifikator']);
        });
    }

    public function lunasiUtang(Pengguna $pemilik, Penerimaan $penerimaan): Penerimaan
    {
        if (! $pemilik->hasRole('pemilik')) {
            throw new RuntimeException('Hanya Pemilik yang berhak menandai utang dagang lunas.');
        }

        if ($penerimaan->status_lunas_utang === 'lunas') {
            throw new RuntimeException("Tagihan faktur {$penerimaan->no_faktur} sudah lunas.");
        }

        $penerimaan->status_lunas_utang = 'lunas';
        $penerimaan->tanggal_lunas = now()->toDateString();
        $penerimaan->save();

        $this->auditService->catat(
            $pemilik,
            'penerimaan',
            'LUNASI_UTANG',
            'belum_lunas',
            'lunas',
            "Pelunasan utang faktur {$penerimaan->no_faktur} sebesar Rp ".number_format($penerimaan->total_tagihan, 0, ',', '.')
        );

        return $penerimaan;
    }

    public function konfirmasiPenggantianPemasok(Pengguna $user, ReturPemasok $returPemasok): ReturPemasok
    {
        if (! $user->hasRole('pemasok', 'pemilik')) {
            throw new RuntimeException('Anda tidak memiliki izin untuk mengonfirmasi klaim retur pemasok.');
        }

        if ($user->peran === 'pemasok' && (int) $user->pemasok_id !== (int) $returPemasok->pemasok_id) {
            throw new RuntimeException('Klaim retur ini bukan milik pemasok Anda.');
        }

        $statusLama = $returPemasok->status_klaim;
        $returPemasok->status_klaim = 'selesai_diganti';
        $returPemasok->save();

        $this->auditService->catat(
            $user,
            'retur_pemasok',
            'KONFIRMASI_PENGGANTIAN',
            $statusLama,
            'selesai_diganti',
            "Klaim {$returPemasok->no_retur_pemasok} dikonfirmasi selesai diganti"
        );

        return $returPemasok;
    }
}
