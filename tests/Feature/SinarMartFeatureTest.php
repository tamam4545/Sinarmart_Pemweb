<?php

namespace Tests\Feature;

use App\Models\Barang;
use App\Models\Penerimaan;
use App\Models\Pengguna;
use App\Models\Retur;
use App\Models\ReturPemasok;
use App\Models\Shift;
use App\Models\Transaksi;
use Database\Seeders\DatabaseSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class SinarMartFeatureTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed(DatabaseSeeder::class);
    }

    public function test_halaman_login_dan_semua_halaman_menampilkan_logo_sinarmart(): void
    {
        $this->get(route('login'))
            ->assertOk()
            ->assertSee('logo-sinarmart.png', false)
            ->assertSee('TOKO SINAR MART');

        $pemilik = Pengguna::where('username', 'pemilik')->firstOrFail();

        $this->actingAs($pemilik)
            ->get(route('pemilik.dashboard'))
            ->assertOk()
            ->assertSee('logo-sinarmart.png', false);
    }

    public function test_autentikasi_berbasis_peran_dan_pembatasan_akses(): void
    {
        $kasir = Pengguna::where('username', 'rina')->firstOrFail();
        $admin = Pengguna::where('username', 'admin_gudang')->firstOrFail();
        $pemasok = Pengguna::where('username', 'pemasok')->firstOrFail();

        $this->post(route('login.submit'), [
            'username' => 'rina',
            'password' => 'kasir123',
        ])->assertRedirect(route('kasir.index'));

        $this->actingAs($kasir)->get(route('pemilik.dashboard'))->assertForbidden();
        $this->actingAs($kasir)->get(route('barang.index'))->assertForbidden();
        $this->actingAs($admin)->get(route('pemilik.dashboard'))->assertForbidden();
        $this->actingAs($admin)->get(route('kasir.pos'))->assertForbidden();
        $this->actingAs($pemasok)->get(route('barang.index'))->assertForbidden();
        $this->actingAs($pemasok)->get(route('pemasok.portal'))->assertOk();
    }

    public function test_admin_gudang_crud_barang_dan_nonaktif_tanpa_hapus(): void
    {
        $admin = Pengguna::where('username', 'admin_gudang')->firstOrFail();

        // Admin gudang ditolak jika harga jual < harga beli (Aturan 1)
        $this->actingAs($admin)
            ->post(route('barang.store'), [
                'kode' => 'B099',
                'nama' => 'Produk Rugi',
                'kategori' => 'Sembako',
                'satuan' => 'pcs',
                'harga_beli' => 10000,
                'harga_jual' => 8000,
                'stok' => 5,
                'stok_minimum' => 2,
            ])
            ->assertSessionHasErrors('harga_jual');

        // Admin gudang berhasil menambah barang valid
        $this->actingAs($admin)
            ->post(route('barang.store'), [
                'kode' => 'B006',
                'nama' => 'Mie Instan Goreng',
                'kategori' => 'Makanan Ringan',
                'satuan' => 'bungkus',
                'harga_beli' => 2800,
                'harga_jual' => 3500,
                'stok' => 50,
                'stok_minimum' => 10,
            ])
            ->assertRedirect(route('barang.index'));

        $this->assertDatabaseHas('barang', ['kode' => 'B006', 'aktif' => 1]);

        // Nonaktifkan barang (bukan dihapus)
        $this->actingAs($admin)
            ->patch(route('barang.toggle-status', 'B006'))
            ->assertRedirect(route('barang.index'));

        $this->assertDatabaseHas('barang', ['kode' => 'B006', 'aktif' => 0]);
    }

    public function test_penerimaan_menunggu_verifikasi_dan_hanya_jumlah_baik_menambah_stok(): void
    {
        $admin = Pengguna::where('username', 'admin_gudang')->firstOrFail();
        $pemilik = Pengguna::where('username', 'pemilik')->firstOrFail();

        $stokAwalB004 = Barang::findOrFail('B004')->stok; // 10

        // Catat penerimaan baru: faktur 10, baik 8, rusak 2 -> stok belum berubah
        $this->actingAs($admin)
            ->post(route('pengadaan.penerimaan.store'), [
                'no_faktur' => 'FKT-TEST-001',
                'pemasok_id' => 1,
                'tanggal' => now()->toDateString(),
                'status_bayar' => 'utang',
                'items' => [
                    [
                        'kode_barang' => 'B004',
                        'jumlah_faktur' => 10,
                        'jumlah_baik' => 8,
                        'jumlah_rusak' => 2,
                        'catatan' => '2 dus penyok',
                    ],
                ],
            ])
            ->assertRedirect(route('pengadaan.index', ['tab' => 'verifikasi']));

        $this->assertSame($stokAwalB004, Barang::findOrFail('B004')->fresh()->stok);

        // Pemilik memverifikasi penerimaan seed FKT-20261205-001 (24 faktur: 22 baik, 2 rusak)
        $penerimaanSeed = Penerimaan::where('no_faktur', 'FKT-20261205-001')->firstOrFail();

        $this->actingAs($pemilik)
            ->post(route('pengadaan.penerimaan.verifikasi', $penerimaanSeed), [
                'keputusan' => 'setuju',
            ])
            ->assertRedirect(route('pengadaan.index', ['tab' => 'verifikasi']));

        // Stok B004 bertambah +22 (bukan +24)
        $this->assertSame($stokAwalB004 + 22, Barang::findOrFail('B004')->fresh()->stok);
        $this->assertDatabaseHas('retur_pemasok', [
            'penerimaan_id' => $penerimaanSeed->id,
            'kode_barang' => 'B004',
            'jumlah_rusak' => 2,
            'status_klaim' => 'klaim_retur',
        ]);
        $this->assertDatabaseHas('jejak_perubahan', [
            'tabel' => 'barang',
            'aksi' => 'VERIFIKASI_PENERIMAAN',
        ]);
    }

    public function test_pemilik_menandai_transaksi_diduga_duplikat_dengan_alasan_wajib(): void
    {
        $pemilik = Pengguna::where('username', 'pemilik')->firstOrFail();
        $trxDuplikat = Transaksi::where('no_transaksi', 'TRX-20261205-0008')->firstOrFail();

        $this->actingAs($pemilik)
            ->post(route('transaksi.duplikat', $trxDuplikat), ['alasan' => ''])
            ->assertSessionHasErrors('alasan');

        $this->actingAs($pemilik)
            ->post(route('transaksi.duplikat', $trxDuplikat), [
                'alasan' => 'Kirim ulang tanpa kunci idempoten, identik dengan TRX-20261205-0007',
            ])
            ->assertRedirect(route('transaksi.index'));

        $this->assertSame('diduga_duplikat', $trxDuplikat->fresh()->status);
        $this->assertDatabaseHas('jejak_perubahan', [
            'tabel' => 'transaksi',
            'aksi' => 'TANDAI_DUPLIKAT',
        ]);
    }

    public function test_retur_pelanggan_maksimal_2_hari_dan_barang_rusak_tidak_kembali_ke_stok(): void
    {
        $pemilik = Pengguna::where('username', 'pemilik')->firstOrFail();
        $kasir = Pengguna::where('username', 'rina')->firstOrFail();

        $stokB003Awal = Barang::findOrFail('B003')->stok; // 120
        $returSeed = Retur::where('no_retur', 'RTR-20261206-0001')->firstOrFail();

        // Pemilik menyetujui retur botol bocor (layak_jual = 0) -> stok tidak bertambah
        $this->actingAs($pemilik)
            ->post(route('retur.verifikasi', $returSeed), [
                'keputusan' => 'setuju',
                'catatan_verifikasi' => 'Disetujui, barang rusak dicatat kerugian',
            ])
            ->assertRedirect(route('retur.index'));

        $this->assertSame('disetujui', $returSeed->fresh()->status);
        $this->assertSame($stokB003Awal, Barang::findOrFail('B003')->fresh()->stok);
        $this->assertEquals(3800.0, $returSeed->fresh()->biaya_kerusakan);

        // Pengajuan retur untuk transaksi yang lebih dari 2 hari lalu harus ditolak (Aturan 7)
        $this->actingAs($kasir)
            ->post(route('retur.store'), [
                'no_transaksi' => 'TRX-20261205-0007',
                'kode_barang' => 'B001',
                'jumlah' => 1,
                'tindakan' => 'uang_kembali',
                'alasan' => 'Coba retur lewat 2 hari',
            ]);

        // Shift 1 transaksi tanggal 2026-12-05 (bisa >2 hari atau <=2 hari tergantung clock saat test; pastikan uji tanggal lampau eksplisit)
        $trxLama = Transaksi::create([
            'no_transaksi' => 'TRX-20250101-0001',
            'kunci_idempoten' => 'KUNCI-LAMA-001',
            'shift_id' => 1,
            'waktu' => now()->subDays(4),
            'subtotal' => 68000,
            'diskon' => 0,
            'total' => 68000,
            'metode_bayar' => 'tunai',
            'nominal_bayar' => 70000,
            'kembalian' => 2000,
            'status' => 'lunas',
            'status_kirim' => 'TERKIRIM',
        ]);
        $trxLama->details()->create([
            'kode_barang' => 'B001',
            'jumlah' => 1,
            'harga_satuan' => 68000,
            'harga_beli' => 62000,
        ]);

        $this->actingAs($kasir)
            ->post(route('retur.store'), [
                'no_transaksi' => $trxLama->no_transaksi,
                'kode_barang' => 'B001',
                'jumlah' => 1,
                'tindakan' => 'uang_kembali',
                'alasan' => 'Lewat batas 2 hari',
            ])
            ->assertSessionHasErrors('retur');
    }

    public function test_kasir_buka_shift_transaksi_diskon_idempotensi_dan_tutup_shift(): void
    {
        $kasir = Pengguna::where('username', 'rina')->firstOrFail();

        // Buka shift baru (Aturan 9)
        $this->actingAs($kasir)
            ->post(route('kasir.buka-shift.store'), ['modal_awal' => 200000])
            ->assertRedirect(route('kasir.pos'));

        // Buka shift kedua harus ditolak (Aturan Bisnis 9)
        $this->actingAs($kasir)
            ->post(route('kasir.buka-shift.store'), ['modal_awal' => 100000])
            ->assertRedirect(route('kasir.buka-shift'))
            ->assertSessionHasErrors('modal_awal');

        // Checkout: Beras 1 (68rb) + Minyak 2 (36rb) + Teh 3 (15rb) = Subtotal 119.000 -> Diskon 5% (5.950) -> Total 113.050
        $idempotenKey = 'TEST-IDEM-0001';
        $payload = [
            'kunci_idempoten' => $idempotenKey,
            'metode_bayar' => 'tunai',
            'nominal_bayar' => 120000,
            'items' => [
                ['kode_barang' => 'B001', 'jumlah' => 1],
                ['kode_barang' => 'B002', 'jumlah' => 2],
                ['kode_barang' => 'B003', 'jumlah' => 3],
            ],
        ];

        $res1 = $this->actingAs($kasir)->postJson(route('kasir.checkout'), $payload);
        $res1->assertOk()
            ->assertJsonPath('ok', true)
            ->assertJsonPath('is_duplicate_ignored', false)
            ->assertJsonPath('transaksi.subtotal', 119000)
            ->assertJsonPath('transaksi.diskon', 5950)
            ->assertJsonPath('transaksi.total', 113050)
            ->assertJsonPath('transaksi.kembalian', 6950);

        // Kirim ulang dengan kunci idempoten sama (simulasi sync offline) -> dicegah!
        $res2 = $this->actingAs($kasir)->postJson(route('kasir.checkout'), $payload);
        $res2->assertOk()
            ->assertJsonPath('ok', true)
            ->assertJsonPath('is_duplicate_ignored', true);

        $this->assertSame(1, Transaksi::where('kunci_idempoten', $idempotenKey)->count());

        // Tutup shift dengan uang fisik kurang Rp 5.000
        $this->actingAs($kasir)
            ->post(route('kasir.tutup-shift.store'), [
                'uang_fisik' => 308050,
                'catatan_klarifikasi' => 'Ambil Rp5.000 beli plastik',
            ])
            ->assertRedirect(route('kasir.buka-shift'));

        $shiftBaru = Shift::where('kasir_id', $kasir->id)->latest('id')->firstOrFail();
        $this->assertTrue($shiftBaru->terkunci);
        $this->assertEquals(-5000.0, $shiftBaru->selisih);
    }

    public function test_portal_pemasok_konfirmasi_penggantian_retur(): void
    {
        $pemilik = Pengguna::where('username', 'pemilik')->firstOrFail();
        $pemasok = Pengguna::where('username', 'pemasok')->firstOrFail();

        $penerimaanSeed = Penerimaan::where('no_faktur', 'FKT-20261205-001')->firstOrFail();
        $this->actingAs($pemilik)
            ->post(route('pengadaan.penerimaan.verifikasi', $penerimaanSeed), ['keputusan' => 'setuju']);

        $klaim = ReturPemasok::firstOrFail();

        $this->actingAs($pemasok)
            ->post(route('pemasok.retur.konfirmasi', $klaim))
            ->assertRedirect(route('pemasok.portal'));

        $this->assertSame('selesai_diganti', $klaim->fresh()->status_klaim);
    }

    public function test_semua_halaman_utama_menampilkan_logo_di_kiri_atas_dan_bebas_galat(): void
    {
        $pemilik = Pengguna::where('username', 'pemilik')->firstOrFail();
        $admin = Pengguna::where('username', 'admin_gudang')->firstOrFail();
        $kasir = Pengguna::where('username', 'rina')->firstOrFail();
        $pemasok = Pengguna::where('username', 'pemasok')->firstOrFail();

        $this->actingAs($pemilik)->get(route('pemilik.dashboard'))->assertOk()->assertSee('logo-sinarmart.png', false);
        $this->actingAs($pemilik)->get(route('pemilik.jejak'))->assertOk()->assertSee('logo-sinarmart.png', false);
        $this->actingAs($pemilik)->get(route('transaksi.index'))->assertOk()->assertSee('logo-sinarmart.png', false);
        $this->actingAs($pemilik)->get(route('shift.index'))->assertOk()->assertSee('logo-sinarmart.png', false);
        $this->actingAs($pemilik)->get(route('retur.index'))->assertOk()->assertSee('logo-sinarmart.png', false);
        $this->actingAs($admin)->get(route('barang.index'))->assertOk()->assertSee('logo-sinarmart.png', false);
        $this->actingAs($admin)->get(route('pengadaan.index'))->assertOk()->assertSee('logo-sinarmart.png', false);
        $this->actingAs($kasir)->get(route('kasir.buka-shift'))->assertOk()->assertSee('logo-sinarmart.png', false);
        $this->actingAs($kasir)->get(route('kasir.riwayat'))->assertOk()->assertSee('logo-sinarmart.png', false);
        $this->actingAs($pemasok)->get(route('pemasok.portal'))->assertOk()->assertSee('logo-sinarmart.png', false);
    }

    public function test_tanpa_diskon_tepat_100_ribu_dan_validasi_stok_serta_uang_kurang(): void
    {
        $kasir = Pengguna::where('username', 'rina')->firstOrFail();
        $this->actingAs($kasir)->post(route('kasir.buka-shift.store'), ['modal_awal' => 100000]);

        // Tepat Rp100.000: Teh Botol 20 x 5.000 = 100.000 -> Diskon harus 0
        $this->actingAs($kasir)->postJson(route('kasir.checkout'), [
            'kunci_idempoten' => 'TEST-BOUNDARY-100K',
            'metode_bayar' => 'tunai',
            'nominal_bayar' => 100000,
            'items' => [['kode_barang' => 'B003', 'jumlah' => 20]],
        ])->assertOk()
            ->assertJsonPath('transaksi.subtotal', 100000)
            ->assertJsonPath('transaksi.diskon', 0)
            ->assertJsonPath('transaksi.total', 100000);

        // Pembayaran tunai kurang -> ditolak (422)
        $this->actingAs($kasir)->postJson(route('kasir.checkout'), [
            'kunci_idempoten' => 'TEST-KURANG-BAYAR',
            'metode_bayar' => 'tunai',
            'nominal_bayar' => 1000,
            'items' => [['kode_barang' => 'B003', 'jumlah' => 2]],
        ])->assertStatus(422)->assertJsonPath('ok', false);

        // Stok tidak mencukupi (B005 stok 8, minta 99) -> ditolak (422)
        $this->actingAs($kasir)->postJson(route('kasir.checkout'), [
            'kunci_idempoten' => 'TEST-STOK-KURANG',
            'metode_bayar' => 'tunai',
            'nominal_bayar' => 5000000,
            'items' => [['kode_barang' => 'B005', 'jumlah' => 99]],
        ])->assertStatus(422)->assertJsonPath('ok', false);
    }
}
