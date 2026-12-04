<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        Schema::create('pemasok', function (Blueprint $table): void {
            $table->id();
            $table->string('nama', 100);
            $table->string('kontak', 30)->nullable();
            $table->string('alamat', 200)->nullable();
            $table->integer('tempo_default_hari')->default(30);
        });

        Schema::create('pengguna', function (Blueprint $table): void {
            $table->id();
            $table->string('nama', 100);
            $table->string('username', 50)->unique();
            $table->string('password_hash', 255);
            $table->enum('peran', ['pemilik', 'kasir', 'admin_gudang', 'pemasok']);
            $table->foreignId('pemasok_id')->nullable()->constrained('pemasok')->nullOnDelete();
            $table->boolean('aktif')->default(true);
            $table->rememberToken();
        });

        Schema::create('barang', function (Blueprint $table): void {
            $table->string('kode', 20)->primary();
            $table->string('nama', 100);
            $table->string('kategori', 50);
            $table->string('satuan', 30);
            $table->decimal('harga_beli', 12, 2);
            $table->decimal('harga_jual', 12, 2);
            $table->integer('stok')->default(0);
            $table->integer('stok_minimum')->default(0);
            $table->boolean('aktif')->default(true);
        });

        Schema::create('purchase_order', function (Blueprint $table): void {
            $table->id();
            $table->string('no_po', 30)->unique();
            $table->foreignId('pemasok_id')->constrained('pemasok');
            $table->date('tanggal');
            $table->enum('status', ['Menunggu Penerimaan', 'Diterima Sebagian', 'Selesai', 'Dibatalkan'])
                ->default('Menunggu Penerimaan');
            $table->text('catatan')->nullable();
            $table->decimal('total_estimasi', 12, 2)->default(0);
            $table->foreignId('dibuat_oleh')->constrained('pengguna');
        });

        Schema::create('detail_purchase_order', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('po_id')->constrained('purchase_order')->cascadeOnDelete();
            $table->string('kode_barang', 20);
            $table->integer('jumlah_pesan');
            $table->decimal('harga_beli_satuan', 12, 2);

            $table->foreign('kode_barang')->references('kode')->on('barang');
        });

        Schema::create('penerimaan', function (Blueprint $table): void {
            $table->id();
            $table->string('no_faktur', 50)->unique();
            $table->foreignId('po_id')->nullable()->constrained('purchase_order')->nullOnDelete();
            $table->foreignId('pemasok_id')->constrained('pemasok');
            $table->date('tanggal');
            $table->enum('status_verifikasi', ['menunggu', 'disetujui', 'ditolak'])->default('menunggu');
            $table->enum('status_bayar', ['tunai', 'utang']);
            $table->date('jatuh_tempo')->nullable();
            $table->decimal('total_tagihan', 12, 2)->default(0);
            $table->enum('status_lunas_utang', ['lunas', 'belum_lunas'])->default('lunas');
            $table->date('tanggal_lunas')->nullable();
            $table->text('catatan_penerimaan')->nullable();
            $table->foreignId('dibuat_oleh')->constrained('pengguna');
            $table->foreignId('diverifikasi_oleh')->nullable()->constrained('pengguna');
        });

        Schema::create('detail_penerimaan', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('penerimaan_id')->constrained('penerimaan')->cascadeOnDelete();
            $table->string('kode_barang', 20);
            $table->integer('jumlah_faktur');
            $table->integer('jumlah_baik')->default(0);
            $table->integer('jumlah_rusak')->default(0);
            $table->text('catatan')->nullable();

            $table->foreign('kode_barang')->references('kode')->on('barang');
        });

        Schema::create('retur_pemasok', function (Blueprint $table): void {
            $table->id();
            $table->string('no_retur_pemasok', 40)->unique();
            $table->foreignId('penerimaan_id')->constrained('penerimaan')->cascadeOnDelete();
            $table->foreignId('pemasok_id')->constrained('pemasok');
            $table->string('kode_barang', 20);
            $table->integer('jumlah_rusak');
            $table->text('catatan')->nullable();
            $table->enum('status_klaim', ['menunggu_verifikasi', 'klaim_retur', 'selesai_diganti', 'ditolak'])
                ->default('klaim_retur');
            $table->dateTime('tanggal')->useCurrent();
            $table->foreignId('diverifikasi_oleh')->nullable()->constrained('pengguna');

            $table->foreign('kode_barang')->references('kode')->on('barang');
        });

        Schema::create('shift', function (Blueprint $table): void {
            $table->id();
            $table->string('kode_shift', 30)->nullable()->unique();
            $table->foreignId('kasir_id')->constrained('pengguna');
            $table->dateTime('waktu_buka');
            $table->dateTime('waktu_tutup')->nullable();
            $table->decimal('modal_awal', 12, 2);
            $table->decimal('total_tunai', 12, 2)->default(0);
            $table->decimal('total_nontunai', 12, 2)->default(0);
            $table->integer('total_transaksi')->default(0);
            $table->decimal('uang_fisik', 12, 2)->nullable();
            $table->decimal('selisih', 12, 2)->nullable();
            $table->boolean('terkunci')->default(false);
            $table->text('catatan_klarifikasi')->nullable();
        });

        Schema::create('transaksi', function (Blueprint $table): void {
            $table->id();
            $table->string('no_transaksi', 50)->unique();
            $table->string('kunci_idempoten', 100)->nullable()->unique();
            $table->foreignId('shift_id')->constrained('shift');
            $table->dateTime('waktu');
            $table->decimal('subtotal', 12, 2);
            $table->decimal('diskon', 12, 2)->default(0);
            $table->decimal('total', 12, 2);
            $table->enum('metode_bayar', ['tunai', 'qris', 'transfer']);
            $table->decimal('nominal_bayar', 12, 2);
            $table->decimal('kembalian', 12, 2)->default(0);
            $table->string('referensi_bayar', 100)->nullable();
            $table->enum('status', ['lunas', 'diduga_duplikat'])->default('lunas');
            $table->enum('status_kirim', ['TERKIRIM', 'PENDING'])->default('TERKIRIM');
        });

        Schema::create('detail_transaksi', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('transaksi_id')->constrained('transaksi');
            $table->string('kode_barang', 20);
            $table->integer('jumlah');
            $table->decimal('harga_satuan', 12, 2);
            $table->decimal('harga_beli', 12, 2);

            $table->foreign('kode_barang')->references('kode')->on('barang');
        });

        Schema::create('retur', function (Blueprint $table): void {
            $table->id();
            $table->string('no_retur', 50)->unique();
            $table->foreignId('transaksi_id')->constrained('transaksi');
            $table->string('kode_barang', 20);
            $table->integer('jumlah');
            $table->text('alasan');
            $table->enum('tindakan', ['uang_kembali', 'tukar_barang']);
            $table->boolean('layak_jual')->default(false);
            $table->enum('status', ['menunggu', 'disetujui', 'ditolak'])->default('menunggu');
            $table->dateTime('tanggal')->useCurrent();
            $table->decimal('biaya_kerusakan', 12, 2)->default(0);
            $table->foreignId('dibuat_oleh')->nullable()->constrained('pengguna');
            $table->foreignId('disetujui_oleh')->nullable()->constrained('pengguna');
            $table->text('catatan_verifikasi')->nullable();

            $table->foreign('kode_barang')->references('kode')->on('barang');
        });

        Schema::create('jejak_perubahan', function (Blueprint $table): void {
            $table->id();
            $table->dateTime('waktu')->useCurrent();
            $table->foreignId('pengguna_id')->nullable()->constrained('pengguna');
            $table->string('tabel', 50);
            $table->string('aksi', 50);
            $table->text('nilai_lama')->nullable();
            $table->text('nilai_baru')->nullable();
            $table->text('alasan')->nullable();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('jejak_perubahan');
        Schema::dropIfExists('retur');
        Schema::dropIfExists('detail_transaksi');
        Schema::dropIfExists('transaksi');
        Schema::dropIfExists('shift');
        Schema::dropIfExists('retur_pemasok');
        Schema::dropIfExists('detail_penerimaan');
        Schema::dropIfExists('penerimaan');
        Schema::dropIfExists('detail_purchase_order');
        Schema::dropIfExists('purchase_order');
        Schema::dropIfExists('barang');
        Schema::dropIfExists('pengguna');
        Schema::dropIfExists('pemasok');
    }
};
