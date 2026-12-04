<<<<<<< HEAD
# Aplikasi Web POS, Inventaris & Pelaporan — Toko Sinar Mart

Aplikasi web dinamis berbasis **Laravel 13**, **Tailwind CSS v4**, dan **MySQL** untuk operasional **Toko Sinar Mart** (minimarket keluarga, jam operasional 07.00–21.00 WIB, 2 shift kasir, pembayaran Tunai/QRIS/Transfer, 12 pemasok tetap).

Proyek ini dikembangkan untuk memenuhi **3 acuan utama secara terintegrasi**:
1. **Soal SAS Pemrograman Web 2 (`SAS_Web2_Pemrograman_Web_2_Soal.docx` Bagian C Tugas 1–5)** beserta seluruh 10 Aturan Bisnis, Bukti Kejadian 1–5, dan skema database `db_sinarmart`.
2. **Proyek Desktop Java NetBeans (`SinarMart-Java`)** dengan kesetaraan fitur (11–12 identik): 4 peran pengguna, Purchase Order (PO), Penerimaan & Verifikasi Barang Masuk, Retur Pemasok, Kartu Utang Dagang, Portal Pemasok, Kasir POS, Antrean Offline & *Idempotency Key*, Struk Thermal, Buka/Tutup Shift, serta Laporan Laba Kotor Per Produk.
3. **Use Case Diagram (`SAS_PBO_SinarMart.drawio.xml`)** mencakup 4 aktor (**Kasir**, **Admin Gudang**, **Pemilik**, **Pemasok**) dan seluruh 12 use case utama.

---

## Deskripsi Singkat Aplikasi

Toko Sinar Mart sebelumnya mencatat penjualan dan stok secara manual menggunakan buku tulis dan kalkulator, yang menyebabkan salah harga, stok kosong tidak terdeteksi, selisih kas laci tanpa jejak, transaksi duplikat saat jaringan terputus, dan keterlambatan laporan harian/bulanan. Aplikasi ini menggantikan pencatatan manual dengan sistem web multi-role yang aman (autentikasi ter-hash, proteksi CSRF, pembatasan peran via middleware, transaksi database atomik, dan *audit trail* `jejak_perubahan`).

---

## Fitur Utama Aplikasi

1. **Autentikasi & Otorisasi Berbasis Peran (`Pemilik`, `Admin Gudang`, `Kasir`, `Pemasok`)**:
   - Password di-hash menggunakan Bcrypt (serta kompatibel dengan hash SHA-256 bawaan dump `db_sinarmart (2).sql` yang otomatis ditingkatkan ke Bcrypt saat login).
   - Middleware peran (`EnsureRole`) membatasi akses setiap rute sesuai Aturan Bisnis 10.
2. **Logo Toko Sinar Mart di Kiri Atas Setiap Halaman**:
   - Tersedia di navbar/header kiri atas seluruh halaman (termasuk halaman Login dan Struk) melalui komponen `resources/views/components/brand-logo.blade.php` dan file gambar `public/images/logo-sinarmart.png`.
3. **Manajemen Barang, Harga & Peringatan Stok Menipis**:
   - Kode barang unik (barcode), kategori, satuan, harga beli, harga jual, stok, stok minimum, dan status **Aktif/Nonaktif** (barang tidak pernah dihapus demi menjaga histori transaksi).
   - Validasi harga jual tidak boleh lebih rendah dari harga beli (kecuali disetujui Pemilik dengan alasan tercatat di `jejak_perubahan`).
4. **Pengadaan (Purchase Order), Penerimaan Barang & Kartu Utang Dagang**:
   - Pembuatan PO ke 12 pemasok tetap.
   - Pencatatan penerimaan barang masuk (nomor faktur, jumlah faktur, jumlah kondisi baik, jumlah kondisi rusak/cacat, metode bayar Tunai/Utang + jatuh tempo).
   - Status awal penerimaan adalah **`menunggu`** dan **belum menambah stok jual** sebelum diverifikasi Pemilik.
   - Saat disetujui Pemilik, **hanya `jumlah_baik`** yang menambah stok jual, sedangkan **`jumlah_rusak`** otomatis membuat klaim **`retur_pemasok`** dan tercatat di `jejak_perubahan`.
   - Kartu Utang Dagang menampilkan tagihan utang pemasok, jatuh tempo, dan tombol pelunasan oleh Pemilik.
5. **Kasir POS, Pembayaran, Struk & Sinkronisasi Offline (*Idempotency*)**:
   - Wajib Buka Shift sebelum bertransaksi; satu kasir hanya boleh memiliki satu shift terbuka (Aturan 9).
   - Katalog barang aktif, keranjang belanja, validasi stok cukup (Aturan 2), **diskon otomatis 5% untuk subtotal > Rp100.000** (Aturan 3).
   - Metode bayar **Tunai** (validasi uang cukup & hitung kembalian, Aturan 4), **QRIS**, dan **Transfer Bank**.
   - Penomoran otomatis `TRX-yyyyMMdd-NNNN` (Aturan 5) & pencetakan struk persis format stimulus soal (cetak browser & unduh `.txt`).
   - Simulasi mode **Online / Offline** dengan antrean lokal browser (`localStorage`) dan **`kunci_idempoten`** (UUID) untuk mencegah pencatatan ganda (menyelesaikan Bukti 1 & 2).
6. **Status Transaksi & Penanda "Diduga Duplikat"**:
   - Transaksi lunas bersifat *immutable* (tidak dapat diubah nominal/itemnya maupun dihapus, Aturan 6).
   - Deteksi otomatis kandidat transaksi duplikat (rincian & total identik, kasir sama, selisih waktu <= 5 menit, atau tanpa kunci idempoten).
   - Pemilik dapat menandai transaksi sebagai **`diduga_duplikat`** dengan alasan wajib yang tercatat ke `jejak_perubahan`.
7. **Retur Barang Pelanggan**:
   - Wajib menyertakan nomor struk sah dan maksimal **2 hari (48 jam)** setelah transaksi (Aturan 7).
   - Verifikasi oleh Pemilik: barang layak jual (`uang_kembali`) kembali ke stok jual; barang rusak/bocor **tidak masuk kembali ke stok jual** dan dicatat sebagai **`biaya_kerusakan`** (kerugian).
8. **Tutup Shift & Ringkasan Selisih Kas**:
   - Menghitung otomatis uang seharusnya (`modal_awal + total_tunai`), membandingkan dengan uang fisik di laci, menghitung selisih, mengunci shift (`terkunci = 1`), dan menyimpan catatan klarifikasi.
9. **Dashboard Analitik Pemilik & Jejak Perubahan**:
   - Penjualan hari ini & per periode (Semua / Harian / Mingguan / Bulanan), estimasi laba kotor bersih, tabel laba kotor per produk, grafik barang terlaris, komposisi metode bayar, stok menipis, antrean verifikasi, dan ekspor laporan `.txt`.

---

## Fitur per Role Pengguna

| Role | Fitur & Hak Akses | Rute Utama |
|---|---|---|
| **Pemilik** (`pemilik`) | Mengakses seluruh modul dan laporan: Dashboard kinerja & laba kotor per produk, ekspor laporan `.txt`, verifikasi penerimaan barang (stok baik masuk, barang rusak jadi klaim retur), pelunasan utang dagang, penandaan transaksi `diduga_duplikat` + alasan, persetujuan retur pelanggan, ringkasan tutup shift + catatan klarifikasi, CRUD barang & persetujuan harga khusus, Kasir POS, Portal Pemasok, serta Jejak Perubahan (*audit trail*). | `/dashboard/pemilik`, `/barang`, `/pengadaan`, `/transaksi`, `/retur`, `/shift`, `/jejak-perubahan`, `/kasir`, `/pemasok/portal` |
| **Admin Gudang** (`admin_gudang`) | Login/Logout, CRUD data barang (tambah, ubah, nonaktifkan — bukan hapus), melihat peringatan stok menipis, membuat Purchase Order (PO) ke 12 pemasok tetap, dan mencatat penerimaan barang masuk (faktur, jumlah baik, jumlah rusak, catatan kondisi, tunai/utang) dengan status `menunggu` verifikasi Pemilik. | `/barang`, `/pengadaan` |
| **Kasir** (`kasir`) | Login/Logout, Buka Shift kasir (validasi shift tunggal), Transaksi penjualan POS (cari barang, keranjang, diskon 5% > Rp100.000), Pembayaran (Tunai/QRIS/Transfer), Cetak & unduh struk `.txt`, Simulasi putus jaringan & sinkronisasi antrean offline (*idempotency*), Pengajuan retur pelanggan (cek struk & batas 2 hari), serta Tutup Shift & input uang fisik laci. | `/kasir/buka-shift`, `/kasir/pos`, `/kasir/riwayat`, `/kasir/tutup-shift`, `/retur` |
| **Pemasok** (`pemasok`) | Login/Logout, Portal khusus pemasok (otomatis terfilter sesuai akun pemasok): melihat Purchase Order (PO) masuk dari toko, melihat catatan penerimaan & rincian barang rusak/cacat, mengonfirmasi penggantian klaim retur barang rusak (`selesai_diganti`), serta memantau status pembayaran (Tunai / Utang Dagang & jatuh tempo). | `/pemasok/portal` |

---

## Akun Uji Default

Semua akun di-seed melalui `DatabaseSeeder`:

| Username | Password | Nama | Peran (`peran`) |
|---|---|---|---|
| `pemilik` | `pemilik123` | Pemilik (Budi Santoso) | `pemilik` |
| `admin_gudang` | `admin123` | Admin Gudang (Agus) | `admin_gudang` |
| `rina` | `kasir123` | Rina | `kasir` |
| `pemasok` | `pemasok123` | CV Tirta Makmur (ID Pemasok: 1) | `pemasok` |
| `budi` | `pemilik123` | Budi Santoso | `pemilik` |
| `agus` | `admin123` | Agus Gudang | `admin_gudang` |
| `pemasok3` | `pemasok123` | CV Minyak Sejahtera Abadi (ID Pemasok: 3) | `pemasok` |

---

## Skema Basis Data & Migrasi

File migrasi utama berada di `database/migrations/2026_12_04_004725_create_sinarmart_tables.php` dan seeder data uji (`db_sinarmart (2).sql` + 12 pemasok tetap) berada di `database/seeders/DatabaseSeeder.php`.

Tabel utama:
- `pengguna` (`id`, `nama`, `username`, `password_hash`, `peran`, `pemasok_id`, `aktif`)
- `pemasok` (`id`, `nama`, `kontak`, `alamat`, `tempo_default_hari`)
- `barang` (`kode` PK, `nama`, `kategori`, `satuan`, `harga_beli`, `harga_jual`, `stok`, `stok_minimum`, `aktif`)
- `purchase_order` & `detail_purchase_order`
- `penerimaan` & `detail_penerimaan` (`status_verifikasi`, `status_bayar`, `jatuh_tempo`, `total_tagihan`, `status_lunas_utang`, `jumlah_baik`, `jumlah_rusak`)
- `retur_pemasok` (klaim barang rusak saat penerimaan ke pemasok)
- `shift` (`kode_shift`, `kasir_id`, `waktu_buka`, `waktu_tutup`, `modal_awal`, `total_tunai`, `total_nontunai`, `uang_fisik`, `selisih`, `terkunci`, `catatan_klarifikasi`)
- `transaksi` & `detail_transaksi` (`no_transaksi`, `kunci_idempoten`, `metode_bayar`, `status` `lunas`/`diduga_duplikat`)
- `retur` (`no_retur`, `transaksi_id`, `kode_barang`, `jumlah`, `alasan`, `tindakan`, `layak_jual`, `status`, `biaya_kerusakan`, `disetujui_oleh`)
- `jejak_perubahan` (`waktu`, `pengguna_id`, `tabel`, `aksi`, `nilai_lama`, `nilai_baru`, `alasan`)

---

## Konfigurasi `.env`

Berikut konfigurasi environment utama pada file `.env` (tersedia juga di `.env.example`):

```env
APP_NAME="Toko Sinar Mart"
APP_ENV=local
APP_KEY=
APP_DEBUG=true
APP_URL=http://localhost:8000

APP_LOCALE=id
APP_FALLBACK_LOCALE=id
APP_FAKER_LOCALE=en_US
APP_TIMEZONE=Asia/Jakarta

DB_CONNECTION=mysql
DB_HOST=127.0.0.1
DB_PORT=3306
DB_DATABASE=db_sinarmart_web
DB_USERNAME=root
DB_PASSWORD=

SESSION_DRIVER=database
SESSION_LIFETIME=120
QUEUE_CONNECTION=database
CACHE_STORE=database
```

> **Catatan:** Jika ingin menjalankan tanpa MySQL (menggunakan SQLite), ubah `DB_CONNECTION=sqlite` dan beri tanda `#` pada `DB_HOST`, `DB_PORT`, `DB_DATABASE`, `DB_USERNAME`, `DB_PASSWORD`, lalu pastikan file `database/database.sqlite` ada.

---

## Cara Clone & Menjalankan Project

### Prasyarat
- PHP >= 8.3 (disarankan 8.3 / 8.4 / 8.5)
- Composer
- Node.js & NPM
- MySQL / MariaDB (misalnya via XAMPP atau Laragon)

### Langkah Instalasi

1. **Clone repository dan masuk ke direktori proyek:**
   ```bash
   git clone <url-repository-anda> SinarMart
   cd SinarMart
   ```

2. **Install dependensi PHP & Node.js:**
   ```bash
   composer install
   npm install
   ```

3. **Salin dan atur file `.env`:**
   ```bash
   cp .env.example .env
   php artisan key:generate
   ```
   Sesuaikan `DB_DATABASE`, `DB_USERNAME`, dan `DB_PASSWORD` pada `.env` (default: `db_sinarmart_web`, user `root`, password kosong).

4. **Buat database di MySQL:**
   ```sql
   CREATE DATABASE IF NOT EXISTS db_sinarmart_web CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;
   ```

5. **Jalankan migrasi dan seeder data awal (`db_sinarmart`):**
   ```bash
   php artisan migrate --seed
   ```

6. **Build aset frontend (Tailwind CSS v4 via Vite):**
   ```bash
   npm run build
   ```

7. **Jalankan server pengembangan Laravel:**
   ```bash
   php artisan serve
   ```
   Buka browser dan akses `http://127.0.0.1:8000`.

---

## Cara Mengganti Logo Toko Sinar Mart

Logo di kiri atas setiap halaman menggunakan:
- File gambar logo: `public/images/logo-sinarmart.png`
- Komponen Blade: `resources/views/components/brand-logo.blade.php`

Untuk memakai logo Anda sendiri:
1. Timpa file `public/images/logo-sinarmart.png` dengan logo baru Anda, **atau** simpan file dengan nama baru di `public/images/`.
2. Jika memakai nama/ekstensi file berbeda, ubah `asset('images/logo-sinarmart.png')` di `resources/views/components/brand-logo.blade.php`. Otomatis seluruh halaman (Login, Dashboard Pemilik, Barang, Pengadaan, Kasir POS, Struk, Retur, Shift, Portal Pemasok) akan langsung menampilkan logo baru Anda di kiri atas.

---

## Pengujian Otomatis

Proyek dilengkapi suite pengujian PHPUnit (`tests/Feature/SinarMartFeatureTest.php`) yang menguji logo di halaman, pembatasan hak akses 4 peran, CRUD barang & nonaktif tanpa hapus, verifikasi penerimaan (hanya stok baik yang masuk), penandaan transaksi diduga duplikat, retur maksimal 2 hari & isolasi barang rusak, buka/tutup shift, diskon 5% > Rp100.000, idempotensi transaksi offline, serta portal pemasok.

Jalankan seluruh pengujian dengan:
```bash
php artisan test
```
=======
# Sinarmart_Pemweb
>>>>>>> 5dca6db53c8f53b215516cd119aac03282227cde