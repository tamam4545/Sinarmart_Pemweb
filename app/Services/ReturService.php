<?php

namespace App\Services;

use App\Models\Barang;
use App\Models\Pengguna;
use App\Models\Retur;
use App\Models\Transaksi;
use Illuminate\Support\Facades\DB;
use InvalidArgumentException;
use RuntimeException;

class ReturService
{
    public function __construct(
        private readonly AuditService $auditService,
    ) {}

    public function ajukanRetur(
        Pengguna $pembuat,
        string $noTransaksi,
        string $kodeBarang,
        int $jumlah,
        string $alasan,
        string $tindakan,
        bool $layakJual
    ): Retur {
        if (! $pembuat->hasRole('kasir', 'pemilik')) {
            throw new RuntimeException('Hanya Kasir atau Pemilik yang dapat mengajukan retur pelanggan.');
        }

        $trx = Transaksi::with('details.barang')
            ->where('no_transaksi', trim($noTransaksi))
            ->first();

        if ($trx === null) {
            throw new InvalidArgumentException("Nomor struk '{$noTransaksi}' tidak ditemukan. Retur wajib menyertakan struk sah.");
        }

        if ($trx->status === 'diduga_duplikat') {
            throw new InvalidArgumentException("Transaksi {$trx->no_transaksi} ditandai diduga duplikat dan tidak dapat diretur.");
        }

        // Aturan Bisnis 7: Retur maksimal 2 hari setelah pembelian
        $selisihJam = $trx->waktu->diffInHours(now(), false);
        if ($selisihJam > 48) {
            throw new InvalidArgumentException('Batas waktu retur maksimal 2 hari (48 jam) setelah transaksi pembelian.');
        }

        $kode = strtoupper(trim($kodeBarang));
        $detail = $trx->details->firstWhere('kode_barang', $kode);
        if ($detail === null) {
            throw new InvalidArgumentException("Barang {$kode} tidak terdapat pada struk {$trx->no_transaksi}.");
        }

        $sudahDiretur = (int) Retur::where('transaksi_id', $trx->id)
            ->where('kode_barang', $kode)
            ->where('status', '<>', 'ditolak')
            ->sum('jumlah');

        if ($jumlah <= 0 || ($sudahDiretur + $jumlah) > $detail->jumlah) {
            throw new InvalidArgumentException("Jumlah retur melebihi sisa qty pada struk (dibeli: {$detail->jumlah}, sudah diretur: {$sudahDiretur}).");
        }

        $today = now()->format('Ymd');
        $prefix = "RTR-{$today}-";
        $seq = Retur::where('no_retur', 'like', $prefix.'%')->count() + 1;
        $noRetur = sprintf('%s%04d', $prefix, $seq);

        $biayaKerusakan = $layakJual ? 0.0 : ($jumlah * $detail->harga_beli);

        $retur = Retur::create([
            'no_retur' => $noRetur,
            'transaksi_id' => $trx->id,
            'kode_barang' => $kode,
            'jumlah' => $jumlah,
            'alasan' => trim($alasan),
            'tindakan' => $tindakan,
            'layak_jual' => $layakJual,
            'status' => 'menunggu',
            'tanggal' => now(),
            'biaya_kerusakan' => $biayaKerusakan,
            'dibuat_oleh' => $pembuat->id,
        ]);

        $this->auditService->catat(
            $pembuat,
            'retur',
            'AJUKAN_RETUR',
            null,
            "no_retur={$noRetur};trx={$trx->no_transaksi};barang={$kode};qty={$jumlah}",
            $alasan
        );

        return $retur->load(['transaksi', 'barang']);
    }

    public function verifikasiRetur(Pengguna $pemilik, Retur $retur, bool $setuju, ?string $catatan = null): Retur
    {
        if (! $pemilik->hasRole('pemilik')) {
            throw new RuntimeException('Hanya Pemilik yang berhak menyetujui atau menolak retur pelanggan.');
        }

        return DB::transaction(function () use ($pemilik, $retur, $setuju, $catatan): Retur {
            $locked = Retur::with('barang', 'transaksi')->lockForUpdate()->findOrFail($retur->id);
            if ($locked->status !== 'menunggu') {
                throw new RuntimeException("Retur {$locked->no_retur} sudah diproses sebelumnya.");
            }

            $locked->disetujui_oleh = $pemilik->id;
            $locked->catatan_verifikasi = $catatan;

            if ($setuju) {
                $locked->status = 'disetujui';
                $barang = Barang::lockForUpdate()->findOrFail($locked->kode_barang);
                $stokLama = $barang->stok;

                if ($locked->layak_jual) {
                    $locked->biaya_kerusakan = 0.0;
                    if ($locked->tindakan === 'uang_kembali') {
                        $barang->stok = $stokLama + $locked->jumlah;
                        $barang->save();
                    }
                } else {
                    // Barang rusak TIDAK dikembalikan ke stok jual dan dicatat sebagai kerugian
                    $locked->biaya_kerusakan = $locked->jumlah * $barang->harga_beli;
                    if ($locked->tindakan === 'tukar_barang' && $barang->stok >= $locked->jumlah) {
                        $barang->stok = $stokLama - $locked->jumlah;
                        $barang->save();
                    }
                }

                $this->auditService->catat(
                    $pemilik,
                    'retur',
                    'SETUJUI_RETUR',
                    "status=menunggu;stok={$stokLama}",
                    "status=disetujui;stok={$barang->stok};kerugian={$locked->biaya_kerusakan}",
                    $catatan ?: "Retur {$locked->no_retur} disetujui ({$locked->alasan})"
                );
            } else {
                $locked->status = 'ditolak';
                $locked->biaya_kerusakan = 0.0;

                $this->auditService->catat(
                    $pemilik,
                    'retur',
                    'TOLAK_RETUR',
                    'menunggu',
                    'ditolak',
                    $catatan ?: "Retur {$locked->no_retur} ditolak"
                );
            }

            $locked->save();

            return $locked->fresh(['barang', 'transaksi', 'penyetuju']);
        });
    }
}
