<?php

use App\Http\Controllers\AuthController;
use App\Http\Controllers\BarangController;
use App\Http\Controllers\KasirController;
use App\Http\Controllers\PemasokPortalController;
use App\Http\Controllers\PemilikDashboardController;
use App\Http\Controllers\PengadaanController;
use App\Http\Controllers\ReturController;
use App\Http\Controllers\ShiftController;
use App\Http\Controllers\TransaksiController;
use App\Models\Pengguna;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Route;

Route::get('/', function () {
    /** @var Pengguna|null $user */
    $user = Auth::user();
    if ($user !== null) {
        return redirect()->route($user->dashboardRouteName());
    }

    return redirect()->route('login');
})->name('home');

Route::middleware('guest')->group(function (): void {
    Route::get('/login', [AuthController::class, 'showLogin'])->name('login');
    Route::post('/login', [AuthController::class, 'login'])->name('login.submit');
});

Route::post('/logout', [AuthController::class, 'logout'])
    ->middleware('auth')
    ->name('logout');

Route::middleware('auth')->group(function (): void {
    // Eksklusif Pemilik: Dashboard analitik, ekspor laporan, status duplikat, ringkasan shift, jejak perubahan
    Route::middleware('role:pemilik')->group(function (): void {
        Route::get('/dashboard/pemilik', [PemilikDashboardController::class, 'dashboard'])->name('pemilik.dashboard');
        Route::get('/laporan/ekspor', [PemilikDashboardController::class, 'exportLaporan'])->name('pemilik.laporan.ekspor');
        Route::get('/jejak-perubahan', [PemilikDashboardController::class, 'jejakPerubahan'])->name('pemilik.jejak');

        Route::get('/transaksi', [TransaksiController::class, 'index'])->name('transaksi.index');
        Route::post('/transaksi/{transaksi}/duplikat', [TransaksiController::class, 'tandaiDuplikat'])->name('transaksi.duplikat');

        Route::get('/shift', [ShiftController::class, 'index'])->name('shift.index');
        Route::post('/shift/{shift}/klarifikasi', [ShiftController::class, 'updateKlarifikasi'])->name('shift.klarifikasi');
        Route::get('/shift/ekspor', [ShiftController::class, 'exportRekap'])->name('shift.ekspor');

        Route::post('/pengadaan/penerimaan/{penerimaan}/verifikasi', [PengadaanController::class, 'verifikasiPenerimaan'])
            ->name('pengadaan.penerimaan.verifikasi');
        Route::post('/pengadaan/penerimaan/{penerimaan}/lunasi', [PengadaanController::class, 'lunasiUtang'])
            ->name('pengadaan.penerimaan.lunasi');

        Route::post('/retur/{retur}/verifikasi', [ReturController::class, 'verifikasi'])->name('retur.verifikasi');
    });

    // Admin Gudang & Pemilik: Kelola Barang, Stok Menipis, PO & Penerimaan Barang
    Route::middleware('role:admin_gudang,pemilik')->group(function (): void {
        Route::get('/barang', [BarangController::class, 'index'])->name('barang.index');
        Route::post('/barang', [BarangController::class, 'store'])->name('barang.store');
        Route::put('/barang/{kode}', [BarangController::class, 'update'])->name('barang.update');
        Route::patch('/barang/{kode}/status', [BarangController::class, 'toggleStatus'])->name('barang.toggle-status');

        Route::get('/pengadaan', [PengadaanController::class, 'index'])->name('pengadaan.index');
        Route::post('/pengadaan/po', [PengadaanController::class, 'storePo'])->name('pengadaan.po.store');
        Route::post('/pengadaan/penerimaan', [PengadaanController::class, 'storePenerimaan'])->name('pengadaan.penerimaan.store');
    });

    // Kasir & Pemilik: Buka Shift, POS, Pembayaran, Struk, Antrean Offline, Tutup Shift, Retur Pelanggan
    Route::middleware('role:kasir,pemilik')->group(function (): void {
        Route::get('/kasir', [KasirController::class, 'index'])->name('kasir.index');
        Route::get('/kasir/buka-shift', [KasirController::class, 'showBukaShift'])->name('kasir.buka-shift');
        Route::post('/kasir/buka-shift', [KasirController::class, 'storeBukaShift'])->name('kasir.buka-shift.store');
        Route::get('/kasir/pos', [KasirController::class, 'pos'])->name('kasir.pos');
        Route::post('/kasir/checkout', [KasirController::class, 'checkout'])->name('kasir.checkout');
        Route::get('/kasir/riwayat', [KasirController::class, 'riwayat'])->name('kasir.riwayat');
        Route::post('/kasir/sync-offline', [KasirController::class, 'syncOffline'])->name('kasir.sync-offline');
        Route::get('/kasir/tutup-shift', [KasirController::class, 'showTutupShift'])->name('kasir.tutup-shift');
        Route::post('/kasir/tutup-shift', [KasirController::class, 'storeTutupShift'])->name('kasir.tutup-shift.store');

        Route::get('/transaksi/{transaksi}/struk', [TransaksiController::class, 'showStruk'])->name('transaksi.struk');
        Route::get('/transaksi/{transaksi}/struk/download', [TransaksiController::class, 'downloadStruk'])->name('transaksi.struk.download');

        Route::get('/retur', [ReturController::class, 'index'])->name('retur.index');
        Route::get('/retur/cek-struk', [ReturController::class, 'cekStruk'])->name('retur.cek-struk');
        Route::post('/retur', [ReturController::class, 'store'])->name('retur.store');
    });

    // Pemasok & Pemilik: Portal Pemasok (PO Masuk, Catatan Barang Rusak, Klaim Retur, Status Pembayaran)
    Route::middleware('role:pemasok,pemilik')->group(function (): void {
        Route::get('/pemasok/portal', [PemasokPortalController::class, 'index'])->name('pemasok.portal');
        Route::post('/pemasok/retur/{returPemasok}/konfirmasi', [PemasokPortalController::class, 'konfirmasiPenggantian'])
            ->name('pemasok.retur.konfirmasi');
    });
});
