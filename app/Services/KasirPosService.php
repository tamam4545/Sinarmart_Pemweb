<?php

namespace App\Services;

use App\Models\Barang;
use App\Models\DetailTransaksi;
use App\Models\Pengguna;
use App\Models\Shift;
use App\Models\Transaksi;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use InvalidArgumentException;
use RuntimeException;

class KasirPosService
{
    public function __construct(
        private readonly AuditService $auditService,
    ) {}

    public function getShiftAktifKasir(Pengguna $kasir): ?Shift
    {
        return Shift::where('kasir_id', $kasir->id)
            ->where('terkunci', false)
            ->whereNull('waktu_tutup')
            ->latest('id')
            ->first();
    }

    public function bukaShift(Pengguna $kasir, float $modalAwal): Shift
    {
        if (! $kasir->hasRole('kasir', 'pemilik')) {
            throw new RuntimeException('Hanya Kasir atau Pemilik yang dapat membuka shift.');
        }

        if ($modalAwal < 0) {
            throw new InvalidArgumentException('Modal awal kas tidak boleh negatif.');
        }

        $existing = $this->getShiftAktifKasir($kasir);
        if ($existing !== null) {
            throw new RuntimeException("Anda masih memiliki shift terbuka ({$existing->kode_shift}). Tutup shift tersebut terlebih dahulu.");
        }

        $today = now()->format('Ymd');
        $prefix = "SFT-{$today}-";
        $seq = Shift::where('kode_shift', 'like', $prefix.'%')->count() + 1;
        $kodeShift = sprintf('%s%04d', $prefix, $seq);

        $shift = Shift::create([
            'kode_shift' => $kodeShift,
            'kasir_id' => $kasir->id,
            'waktu_buka' => now(),
            'modal_awal' => $modalAwal,
            'total_tunai' => 0,
            'total_nontunai' => 0,
            'total_transaksi' => 0,
            'terkunci' => false,
        ]);

        $this->auditService->catat(
            $kasir,
            'shift',
            'BUKA_SHIFT',
            null,
            "kode={$kodeShift};modal_awal={$modalAwal}",
            'Pembukaan shift kasir'
        );

        return $shift;
    }

    /**
     * @param  array<int, array{kode_barang: string, jumlah: int}>  $items
     * @return array{transaksi: Transaksi, is_duplicate_ignored: bool}
     */
    public function simpanTransaksi(
        Pengguna $kasir,
        Shift $shift,
        array $items,
        string $metodeBayar,
        float $nominalBayar,
        ?string $referensiBayar = null,
        ?string $kunciIdempoten = null,
        string $statusKirim = 'TERKIRIM'
    ): array {
        if (! $kasir->hasRole('kasir', 'pemilik')) {
            throw new RuntimeException('Hanya Kasir atau Pemilik yang dapat memproses transaksi penjualan.');
        }

        if ($shift->terkunci || $shift->waktu_tutup !== null) {
            throw new RuntimeException('Shift sudah ditutup atau terkunci.');
        }

        if (empty($items)) {
            throw new InvalidArgumentException('Keranjang belanja tidak boleh kosong.');
        }

        $kunci = $kunciIdempoten ? trim($kunciIdempoten) : (string) Str::uuid();

        $existing = Transaksi::with('details.barang', 'shift.kasir')
            ->where('kunci_idempoten', $kunci)
            ->first();

        if ($existing !== null) {
            return [
                'transaksi' => $existing,
                'is_duplicate_ignored' => true,
            ];
        }

        return DB::transaction(function () use (
            $shift,
            $items,
            $metodeBayar,
            $nominalBayar,
            $referensiBayar,
            $kunci,
            $statusKirim
        ): array {
            $subtotal = 0.0;
            $preparedLines = [];

            foreach ($items as $line) {
                $kode = strtoupper(trim((string) $line['kode_barang']));
                $qty = (int) $line['jumlah'];
                if ($qty <= 0) {
                    throw new InvalidArgumentException("Jumlah beli untuk {$kode} minimal 1.");
                }

                $barang = Barang::lockForUpdate()->findOrFail($kode);
                if (! $barang->aktif) {
                    throw new InvalidArgumentException("Barang '{$barang->nama}' sedang nonaktif.");
                }
                if ($barang->stok < $qty) {
                    throw new InvalidArgumentException("Stok barang '{$barang->nama}' tidak mencukupi (tersedia: {$barang->stok}, diminta: {$qty}).");
                }

                $subtotal += $barang->harga_jual * $qty;
                $preparedLines[] = [
                    'barang' => $barang,
                    'jumlah' => $qty,
                    'harga_satuan' => $barang->harga_jual,
                    'harga_beli' => $barang->harga_beli,
                ];
            }

            // Aturan Bisnis 3: Diskon 5% hanya jika subtotal > Rp100.000
            $diskon = $subtotal > 100000 ? round($subtotal * 0.05, 2) : 0.0;
            $total = $subtotal - $diskon;

            if ($metodeBayar === 'tunai') {
                if ($nominalBayar < $total) {
                    throw new InvalidArgumentException('Nominal pembayaran tunai kurang dari total belanja.');
                }
                $bayarFinal = $nominalBayar;
                $kembalian = $nominalBayar - $total;
            } else {
                $bayarFinal = $total;
                $kembalian = 0.0;
            }

            $today = now()->format('Ymd');
            $prefix = "TRX-{$today}-";
            $seq = Transaksi::where('no_transaksi', 'like', $prefix.'%')->count() + 1;
            $noTransaksi = sprintf('%s%04d', $prefix, $seq);

            $transaksi = Transaksi::create([
                'no_transaksi' => $noTransaksi,
                'kunci_idempoten' => $kunci,
                'shift_id' => $shift->id,
                'waktu' => now(),
                'subtotal' => $subtotal,
                'diskon' => $diskon,
                'total' => $total,
                'metode_bayar' => $metodeBayar,
                'nominal_bayar' => $bayarFinal,
                'kembalian' => $kembalian,
                'referensi_bayar' => $referensiBayar ?: ($metodeBayar === 'tunai' ? null : 'REF-'.now()->format('His')),
                'status' => 'lunas',
                'status_kirim' => $statusKirim,
            ]);

            foreach ($preparedLines as $line) {
                DetailTransaksi::create([
                    'transaksi_id' => $transaksi->id,
                    'kode_barang' => $line['barang']->kode,
                    'jumlah' => $line['jumlah'],
                    'harga_satuan' => $line['harga_satuan'],
                    'harga_beli' => $line['harga_beli'],
                ]);

                $line['barang']->stok -= $line['jumlah'];
                $line['barang']->save();
            }

            $lockedShift = Shift::lockForUpdate()->findOrFail($shift->id);
            if ($metodeBayar === 'tunai') {
                $lockedShift->total_tunai += $total;
            } else {
                $lockedShift->total_nontunai += $total;
            }
            $lockedShift->total_transaksi += 1;
            $lockedShift->save();

            return [
                'transaksi' => $transaksi->load('details.barang', 'shift.kasir'),
                'is_duplicate_ignored' => false,
            ];
        });
    }

    public function tutupShift(Pengguna $kasir, Shift $shift, float $uangFisik, ?string $catatanKlarifikasi = null): Shift
    {
        if (! $kasir->hasRole('kasir', 'pemilik')) {
            throw new RuntimeException('Hanya Kasir atau Pemilik yang dapat menutup shift.');
        }

        if ($shift->terkunci || $shift->waktu_tutup !== null) {
            throw new RuntimeException('Shift sudah ditutup dan terkunci.');
        }

        return DB::transaction(function () use ($kasir, $shift, $uangFisik, $catatanKlarifikasi): Shift {
            $locked = Shift::lockForUpdate()->findOrFail($shift->id);

            $tunaiAktual = (float) Transaksi::where('shift_id', $locked->id)
                ->where('metode_bayar', 'tunai')
                ->where('status', 'lunas')
                ->sum('total');
            $nonTunaiAktual = (float) Transaksi::where('shift_id', $locked->id)
                ->where('metode_bayar', '<>', 'tunai')
                ->where('status', 'lunas')
                ->sum('total');
            $jumlahTrxAktual = Transaksi::where('shift_id', $locked->id)
                ->where('status', 'lunas')
                ->count();

            $uangSeharusnya = $locked->modal_awal + $tunaiAktual;
            $selisih = $uangFisik - $uangSeharusnya;

            $locked->total_tunai = $tunaiAktual;
            $locked->total_nontunai = $nonTunaiAktual;
            $locked->total_transaksi = $jumlahTrxAktual;
            $locked->uang_fisik = $uangFisik;
            $locked->selisih = $selisih;
            $locked->waktu_tutup = now();
            $locked->terkunci = true;
            $locked->catatan_klarifikasi = $catatanKlarifikasi ?: $locked->catatan_klarifikasi;
            $locked->save();

            $this->auditService->catat(
                $kasir,
                'shift',
                'TUTUP_SHIFT',
                'terkunci=0',
                "uang_fisik={$uangFisik};selisih={$selisih};terkunci=1",
                $catatanKlarifikasi ?: 'Penutupan shift kasir'
            );

            return $locked->fresh('kasir');
        });
    }

    public function formatStrukTeks(Transaksi $transaksi): string
    {
        $transaksi->loadMissing('details.barang', 'shift.kasir');

        $lines = [];
        $lines[] = '        TOKO SINAR MART';
        $lines[] = '   Jl. Mawar No. 12, Kota Contoh';
        $lines[] = '----------------------------------';
        $lines[] = sprintf('No   : %s', $transaksi->no_transaksi);
        $lines[] = sprintf('Tgl  : %s', $transaksi->waktu?->format('d/m/Y H:i') ?? '-');
        $lines[] = sprintf('Kasir: %s', $transaksi->shift?->kasir?->nama ?? 'Kasir');
        $lines[] = '----------------------------------';

        foreach ($transaksi->details as $detail) {
            $nama = mb_substr($detail->barang?->nama ?? $detail->kode_barang, 0, 14);
            $qty = $detail->jumlah;
            $harga = $this->formatUang($detail->harga_satuan);
            $sub = $this->formatUang($detail->subtotal());
            $lines[] = sprintf('%-14s  %2d x %7s  %8s', $nama, $qty, $harga, $sub);
        }

        $lines[] = '----------------------------------';
        $lines[] = sprintf('%-25s %8s', 'Subtotal', $this->formatUang($transaksi->subtotal));

        if ($transaksi->diskon > 0) {
            $lines[] = sprintf('%-25s %8s', 'Diskon 5%', '-'.$this->formatUang($transaksi->diskon));
        }

        $lines[] = sprintf('%-25s %8s', 'TOTAL', $this->formatUang($transaksi->total));

        if ($transaksi->metode_bayar === 'tunai') {
            $lines[] = sprintf('%-25s %8s', 'Tunai', $this->formatUang($transaksi->nominal_bayar));
            $lines[] = sprintf('%-25s %8s', 'Kembali', $this->formatUang($transaksi->kembalian));
        } else {
            $lines[] = sprintf('%-25s %8s', strtoupper($transaksi->metode_bayar), $this->formatUang($transaksi->nominal_bayar));
            if ($transaksi->referensi_bayar) {
                $lines[] = sprintf('%-15s: %s', 'Ref', $transaksi->referensi_bayar);
            }
        }

        $lines[] = '----------------------------------';
        $lines[] = '  Terima kasih, selamat belanja';

        return implode("\n", $lines)."\n";
    }

    private function formatUang(float $nominal): string
    {
        return number_format($nominal, 0, ',', '.');
    }
}
