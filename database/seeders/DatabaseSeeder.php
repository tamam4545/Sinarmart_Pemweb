<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;

class DatabaseSeeder extends Seeder
{
    /**
     * Seed the application's database matching db_sinarmart (2).sql & SinarMart-Java.
     */
    public function run(): void
    {
        $this->seedPemasok();
        $this->seedPengguna();
        $this->seedBarang();
        $this->seedPurchaseOrder();
        $this->seedPenerimaan();
        $this->seedShiftDanTransaksi();
        $this->seedRetur();
        $this->seedJejakPerubahan();
    }

    private function seedPemasok(): void
    {
        $pemasok = [
            ['id' => 1, 'nama' => 'CV Tirta Makmur', 'kontak' => '0812-0000-0001', 'alamat' => 'Jl. Raya Serpong No. 12, Tangerang Selatan', 'tempo_default_hari' => 30],
            ['id' => 2, 'nama' => 'PT Sumber Sembako Nusantara', 'kontak' => '0812-0000-0002', 'alamat' => 'Jl. Industri Raya No. 45, Tangerang', 'tempo_default_hari' => 30],
            ['id' => 3, 'nama' => 'CV Minyak Sejahtera Abadi', 'kontak' => '0812-0000-0003', 'alamat' => 'Jl. Gatot Subroto Km. 5, Bekasi', 'tempo_default_hari' => 30],
            ['id' => 4, 'nama' => 'PT Segar Teh Indonesia', 'kontak' => '0812-0000-0004', 'alamat' => 'Jl. Bogor Raya No. 88, Bogor', 'tempo_default_hari' => 14],
            ['id' => 5, 'nama' => 'UD Berkah Pangan Mandiri', 'kontak' => '0812-0000-0005', 'alamat' => 'Jl. Ciputat Raya No. 21, Jakarta Selatan', 'tempo_default_hari' => 30],
            ['id' => 6, 'nama' => 'PT Rasa Pangan Jaya', 'kontak' => '0812-0000-0006', 'alamat' => 'Jl. Daan Mogot Km. 11, Jakarta Barat', 'tempo_default_hari' => 30],
            ['id' => 7, 'nama' => 'CV Bersih Wangi Distribusi', 'kontak' => '0812-0000-0007', 'alamat' => 'Jl. Pahlawan No. 7, Depok', 'tempo_default_hari' => 30],
            ['id' => 8, 'nama' => 'PT Nusantara Kopi Prima', 'kontak' => '0812-0000-0008', 'alamat' => 'Jl. Sudirman No. 99, Jakarta Pusat', 'tempo_default_hari' => 30],
            ['id' => 9, 'nama' => 'UD Sari Manis Gula', 'kontak' => '0812-0000-0009', 'alamat' => 'Jl. Karawaci No. 15, Tangerang', 'tempo_default_hari' => 14],
            ['id' => 10, 'nama' => 'PT Biskuit Prima Sentosa', 'kontak' => '0812-0000-0010', 'alamat' => 'Jl. Cikupa Mas No. 3, Tangerang', 'tempo_default_hari' => 30],
            ['id' => 11, 'nama' => 'CV Karya Rumah Tangga', 'kontak' => '0812-0000-0011', 'alamat' => 'Jl. Pamulang Permai No. 19, Tangsel', 'tempo_default_hari' => 30],
            ['id' => 12, 'nama' => 'PT Mitra Grosir Nasional', 'kontak' => '0812-0000-0012', 'alamat' => 'Jl. BSD Boulevard No. 50, Tangsel', 'tempo_default_hari' => 30],
        ];

        foreach ($pemasok as $row) {
            DB::table('pemasok')->updateOrInsert(['id' => $row['id']], $row);
        }
    }

    private function seedPengguna(): void
    {
        $pemilikHash = Hash::make('pemilik123');
        $kasirHash = Hash::make('kasir123');
        $adminHash = Hash::make('admin123');
        $pemasokHash = Hash::make('pemasok123');

        $users = [
            ['id' => 1, 'nama' => 'Pemilik (Budi Santoso)', 'username' => 'pemilik', 'password_hash' => $pemilikHash, 'peran' => 'pemilik', 'pemasok_id' => null, 'aktif' => 1],
            ['id' => 2, 'nama' => 'Rina', 'username' => 'rina', 'password_hash' => $kasirHash, 'peran' => 'kasir', 'pemasok_id' => null, 'aktif' => 1],
            ['id' => 3, 'nama' => 'Admin Gudang (Agus)', 'username' => 'admin_gudang', 'password_hash' => $adminHash, 'peran' => 'admin_gudang', 'pemasok_id' => null, 'aktif' => 1],
            ['id' => 4, 'nama' => 'Agus Gudang', 'username' => 'agus', 'password_hash' => $adminHash, 'peran' => 'admin_gudang', 'pemasok_id' => null, 'aktif' => 1],
            ['id' => 5, 'nama' => 'Budi Santoso', 'username' => 'budi', 'password_hash' => $pemilikHash, 'peran' => 'pemilik', 'pemasok_id' => null, 'aktif' => 1],
            ['id' => 6, 'nama' => 'CV Tirta Makmur', 'username' => 'pemasok', 'password_hash' => $pemasokHash, 'peran' => 'pemasok', 'pemasok_id' => 1, 'aktif' => 1],
            ['id' => 7, 'nama' => 'CV Minyak Sejahtera Abadi', 'username' => 'pemasok3', 'password_hash' => $pemasokHash, 'peran' => 'pemasok', 'pemasok_id' => 3, 'aktif' => 1],
        ];

        foreach ($users as $user) {
            DB::table('pengguna')->updateOrInsert(['id' => $user['id']], $user);
        }
    }

    private function seedBarang(): void
    {
        $items = [
            ['kode' => 'B001', 'nama' => 'Beras 5 kg', 'kategori' => 'Sembako', 'satuan' => 'kantong', 'harga_beli' => 62000.00, 'harga_jual' => 68000.00, 'stok' => 40, 'stok_minimum' => 10, 'aktif' => 1],
            ['kode' => 'B002', 'nama' => 'Minyak 1 L', 'kategori' => 'Sembako', 'satuan' => 'botol', 'harga_beli' => 16000.00, 'harga_jual' => 18000.00, 'stok' => 60, 'stok_minimum' => 15, 'aktif' => 1],
            ['kode' => 'B003', 'nama' => 'Teh Botol', 'kategori' => 'Minuman', 'satuan' => 'botol', 'harga_beli' => 3800.00, 'harga_jual' => 5000.00, 'stok' => 120, 'stok_minimum' => 24, 'aktif' => 1],
            ['kode' => 'B004', 'nama' => 'Air Mineral 600 ml', 'kategori' => 'Minuman', 'satuan' => 'botol', 'harga_beli' => 2000.00, 'harga_jual' => 3000.00, 'stok' => 10, 'stok_minimum' => 24, 'aktif' => 1],
            ['kode' => 'B005', 'nama' => 'Gula 1 kg', 'kategori' => 'Sembako', 'satuan' => 'kantong', 'harga_beli' => 14000.00, 'harga_jual' => 16000.00, 'stok' => 8, 'stok_minimum' => 12, 'aktif' => 1],
        ];

        foreach ($items as $item) {
            DB::table('barang')->updateOrInsert(['kode' => $item['kode']], $item);
        }
    }

    private function seedPurchaseOrder(): void
    {
        DB::table('purchase_order')->updateOrInsert(
            ['id' => 1],
            [
                'no_po' => 'PO-20261205-0001',
                'pemasok_id' => 1,
                'tanggal' => '2026-12-05',
                'status' => 'Menunggu Penerimaan',
                'catatan' => 'Restock air mineral 1 dus (24 botol)',
                'total_estimasi' => 48000.00,
                'dibuat_oleh' => 3,
            ]
        );

        DB::table('detail_purchase_order')->updateOrInsert(
            ['id' => 1],
            [
                'po_id' => 1,
                'kode_barang' => 'B004',
                'jumlah_pesan' => 24,
                'harga_beli_satuan' => 2000.00,
            ]
        );
    }

    private function seedPenerimaan(): void
    {
        DB::table('penerimaan')->updateOrInsert(
            ['id' => 1],
            [
                'no_faktur' => 'FKT-20261205-001',
                'po_id' => 1,
                'pemasok_id' => 1,
                'tanggal' => '2026-12-05',
                'status_verifikasi' => 'menunggu',
                'status_bayar' => 'utang',
                'jatuh_tempo' => '2026-12-19',
                'total_tagihan' => 48000.00,
                'status_lunas_utang' => 'belum_lunas',
                'tanggal_lunas' => null,
                'catatan_penerimaan' => '22 botol kondisi baik, 2 botol penyok',
                'dibuat_oleh' => 3,
                'diverifikasi_oleh' => null,
            ]
        );

        DB::table('detail_penerimaan')->updateOrInsert(
            ['id' => 1],
            [
                'penerimaan_id' => 1,
                'kode_barang' => 'B004',
                'jumlah_faktur' => 24,
                'jumlah_baik' => 22,
                'jumlah_rusak' => 2,
                'catatan' => '2 botol penyok',
            ]
        );
    }

    private function seedShiftDanTransaksi(): void
    {
        DB::table('shift')->updateOrInsert(
            ['id' => 1],
            [
                'kode_shift' => 'SFT-20261205-0001',
                'kasir_id' => 2,
                'waktu_buka' => '2026-12-05 07:00:00',
                'waktu_tutup' => '2026-12-05 14:00:00',
                'modal_awal' => 200000.00,
                'total_tunai' => 113050.00,
                'total_nontunai' => 0.00,
                'total_transaksi' => 1,
                'uang_fisik' => 308050.00,
                'selisih' => -5000.00,
                'terkunci' => 1,
                'catatan_klarifikasi' => 'Catatan laci: "ambil Rp5.000" tanpa waktu, tujuan, dan persetujuan pemilik',
            ]
        );

        DB::table('transaksi')->updateOrInsert(
            ['id' => 1],
            [
                'no_transaksi' => 'TRX-20261205-0007',
                'kunci_idempoten' => 'KUNCI-RINA-0007',
                'shift_id' => 1,
                'waktu' => '2026-12-05 09:41:00',
                'subtotal' => 119000.00,
                'diskon' => 5950.00,
                'total' => 113050.00,
                'metode_bayar' => 'tunai',
                'nominal_bayar' => 120000.00,
                'kembalian' => 6950.00,
                'referensi_bayar' => null,
                'status' => 'lunas',
                'status_kirim' => 'TERKIRIM',
            ]
        );

        DB::table('transaksi')->updateOrInsert(
            ['id' => 2],
            [
                'no_transaksi' => 'TRX-20261205-0008',
                'kunci_idempoten' => null,
                'shift_id' => 1,
                'waktu' => '2026-12-05 09:42:00',
                'subtotal' => 119000.00,
                'diskon' => 5950.00,
                'total' => 113050.00,
                'metode_bayar' => 'tunai',
                'nominal_bayar' => 120000.00,
                'kembalian' => 6950.00,
                'referensi_bayar' => null,
                'status' => 'lunas',
                'status_kirim' => 'TERKIRIM',
            ]
        );

        $details = [
            ['id' => 1, 'transaksi_id' => 1, 'kode_barang' => 'B001', 'jumlah' => 1, 'harga_satuan' => 68000.00, 'harga_beli' => 62000.00],
            ['id' => 2, 'transaksi_id' => 1, 'kode_barang' => 'B002', 'jumlah' => 2, 'harga_satuan' => 18000.00, 'harga_beli' => 16000.00],
            ['id' => 3, 'transaksi_id' => 1, 'kode_barang' => 'B003', 'jumlah' => 3, 'harga_satuan' => 5000.00, 'harga_beli' => 3800.00],
            ['id' => 4, 'transaksi_id' => 2, 'kode_barang' => 'B001', 'jumlah' => 1, 'harga_satuan' => 68000.00, 'harga_beli' => 62000.00],
            ['id' => 5, 'transaksi_id' => 2, 'kode_barang' => 'B002', 'jumlah' => 2, 'harga_satuan' => 18000.00, 'harga_beli' => 16000.00],
            ['id' => 6, 'transaksi_id' => 2, 'kode_barang' => 'B003', 'jumlah' => 3, 'harga_satuan' => 5000.00, 'harga_beli' => 3800.00],
        ];

        foreach ($details as $detail) {
            DB::table('detail_transaksi')->updateOrInsert(['id' => $detail['id']], $detail);
        }
    }

    private function seedRetur(): void
    {
        DB::table('retur')->updateOrInsert(
            ['id' => 1],
            [
                'no_retur' => 'RTR-20261206-0001',
                'transaksi_id' => 1,
                'kode_barang' => 'B003',
                'jumlah' => 1,
                'alasan' => 'Botol bocor',
                'tindakan' => 'uang_kembali',
                'layak_jual' => 0,
                'status' => 'menunggu',
                'tanggal' => '2026-12-06 09:00:00',
                'biaya_kerusakan' => 3800.00,
                'dibuat_oleh' => 2,
                'disetujui_oleh' => null,
                'catatan_verifikasi' => null,
            ]
        );
    }

    private function seedJejakPerubahan(): void
    {
        DB::table('jejak_perubahan')->updateOrInsert(
            ['id' => 1],
            [
                'waktu' => '2026-12-05 14:05:00',
                'pengguna_id' => 2,
                'tabel' => 'shift',
                'aksi' => 'TUTUP_SHIFT',
                'nilai_lama' => 'terkunci=0',
                'nilai_baru' => 'uang_fisik=308050;selisih=-5000;terkunci=1',
                'alasan' => 'Catatan laci: "ambil Rp5.000" tanpa waktu, tujuan, dan persetujuan pemilik',
            ]
        );
    }
}
