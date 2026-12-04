<?php

namespace App\Http\Controllers;

use App\Models\Barang;
use App\Models\Pengguna;
use App\Services\AuditService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class BarangController extends Controller
{
    public function __construct(
        private readonly AuditService $auditService,
    ) {}

    public function index(Request $request): View
    {
        $q = trim((string) $request->query('q', ''));
        $filter = (string) $request->query('filter', 'semua');

        $query = Barang::query()->orderBy('kode');

        if ($q !== '') {
            $query->where(function ($sub) use ($q): void {
                $sub->where('kode', 'like', "%{$q}%")
                    ->orWhere('nama', 'like', "%{$q}%")
                    ->orWhere('kategori', 'like', "%{$q}%");
            });
        }

        if ($filter === 'menipis') {
            $query->stokMenipis();
        } elseif ($filter === 'aktif') {
            $query->where('aktif', true);
        } elseif ($filter === 'nonaktif') {
            $query->where('aktif', false);
        }

        $barangList = $query->get();
        $jumlahMenipis = Barang::stokMenipis()->count();

        return view('barang.index', [
            'barangList' => $barangList,
            'q' => $q,
            'filter' => $filter,
            'jumlahMenipis' => $jumlahMenipis,
            'kategoriOptions' => ['Sembako', 'Minuman', 'Makanan Ringan', 'Perlengkapan Mandi', 'Kebutuhan Rumah Tangga'],
        ]);
    }

    public function store(Request $request): RedirectResponse
    {
        /** @var Pengguna $user */
        $user = $request->user();

        $data = $request->validate([
            'kode' => ['required', 'string', 'max:20', 'unique:barang,kode'],
            'nama' => ['required', 'string', 'max:100'],
            'kategori' => ['required', 'string', 'max:50'],
            'satuan' => ['required', 'string', 'max:30'],
            'harga_beli' => ['required', 'numeric', 'min:0'],
            'harga_jual' => ['required', 'numeric', 'min:0'],
            'stok' => ['required', 'integer', 'min:0'],
            'stok_minimum' => ['required', 'integer', 'min:0'],
            'alasan_harga' => ['nullable', 'string', 'max:255'],
        ], [
            'kode.unique' => 'Kode barang / barcode sudah terdaftar (harus unik).',
        ]);

        $hargaBeli = (float) $data['harga_beli'];
        $hargaJual = (float) $data['harga_jual'];

        if ($hargaJual < $hargaBeli) {
            if (! $user->hasRole('pemilik')) {
                return back()->withInput()->withErrors([
                    'harga_jual' => 'Harga jual tidak boleh lebih rendah dari harga beli kecuali disetujui Pemilik.',
                ]);
            }
            if (trim((string) ($data['alasan_harga'] ?? '')) === '') {
                return back()->withInput()->withErrors([
                    'alasan_harga' => 'Pemilik wajib mengisi alasan persetujuan jika harga jual di bawah harga beli.',
                ]);
            }
        }

        $barang = Barang::create([
            'kode' => strtoupper(trim($data['kode'])),
            'nama' => trim($data['nama']),
            'kategori' => trim($data['kategori']),
            'satuan' => trim($data['satuan']),
            'harga_beli' => $hargaBeli,
            'harga_jual' => $hargaJual,
            'stok' => (int) $data['stok'],
            'stok_minimum' => (int) $data['stok_minimum'],
            'aktif' => true,
        ]);

        $this->auditService->catat(
            $user,
            'barang',
            'TAMBAH_BARANG',
            null,
            "kode={$barang->kode};nama={$barang->nama};beli={$hargaBeli};jual={$hargaJual};stok={$barang->stok}",
            $data['alasan_harga'] ?? 'Pendaftaran barang baru'
        );

        return redirect()->route('barang.index')
            ->with('success', "Barang '{$barang->nama}' ({$barang->kode}) berhasil ditambahkan.");
    }

    public function update(Request $request, string $kode): RedirectResponse
    {
        /** @var Pengguna $user */
        $user = $request->user();
        $barang = Barang::findOrFail($kode);

        $data = $request->validate([
            'nama' => ['required', 'string', 'max:100'],
            'kategori' => ['required', 'string', 'max:50'],
            'satuan' => ['required', 'string', 'max:30'],
            'harga_beli' => ['required', 'numeric', 'min:0'],
            'harga_jual' => ['required', 'numeric', 'min:0'],
            'stok' => ['required', 'integer', 'min:0'],
            'stok_minimum' => ['required', 'integer', 'min:0'],
            'alasan_ubah' => ['nullable', 'string', 'max:255'],
        ]);

        $hargaBeliBaru = (float) $data['harga_beli'];
        $hargaJualBaru = (float) $data['harga_jual'];

        if ($hargaJualBaru < $hargaBeliBaru) {
            if (! $user->hasRole('pemilik')) {
                return back()->withInput()->withErrors([
                    'harga_jual' => 'Harga jual tidak boleh lebih rendah dari harga beli kecuali disetujui Pemilik.',
                ]);
            }
            if (trim((string) ($data['alasan_ubah'] ?? '')) === '') {
                return back()->withInput()->withErrors([
                    'alasan_ubah' => 'Pemilik wajib mengisi alasan persetujuan harga jual di bawah harga beli.',
                ]);
            }
        }

        $hargaLamaBeli = $barang->harga_beli;
        $hargaLamaJual = $barang->harga_jual;
        $stokMinLama = $barang->stok_minimum;

        $barang->update([
            'nama' => trim($data['nama']),
            'kategori' => trim($data['kategori']),
            'satuan' => trim($data['satuan']),
            'harga_beli' => $hargaBeliBaru,
            'harga_jual' => $hargaJualBaru,
            'stok' => (int) $data['stok'],
            'stok_minimum' => (int) $data['stok_minimum'],
        ]);

        if ($hargaLamaBeli !== $hargaBeliBaru || $hargaLamaJual !== $hargaJualBaru) {
            $this->auditService->catat(
                $user,
                'barang',
                'UBAH_HARGA',
                "kode={$barang->kode};beli={$hargaLamaBeli};jual={$hargaLamaJual}",
                "kode={$barang->kode};beli={$hargaBeliBaru};jual={$hargaJualBaru}",
                $data['alasan_ubah'] ?? 'Pembaruan harga barang'
            );
        }

        if ($stokMinLama !== (int) $data['stok_minimum']) {
            $this->auditService->catat(
                $user,
                'barang',
                'UBAH_STOK_MIN',
                "{$barang->kode}:{$stokMinLama}",
                "{$barang->kode}:{$data['stok_minimum']}",
                $data['alasan_ubah'] ?? 'Penyesuaian batas stok minimum'
            );
        }

        return redirect()->route('barang.index')
            ->with('success', "Data barang '{$barang->nama}' berhasil diperbarui.");
    }

    public function toggleStatus(Request $request, string $kode): RedirectResponse
    {
        /** @var Pengguna $user */
        $user = $request->user();
        $barang = Barang::findOrFail($kode);

        $statusLama = $barang->aktif ? 'aktif' : 'nonaktif';
        $barang->aktif = ! $barang->aktif;
        $barang->save();
        $statusBaru = $barang->aktif ? 'aktif' : 'nonaktif';

        $this->auditService->catat(
            $user,
            'barang',
            'UBAH_STATUS',
            "{$barang->kode}:{$statusLama}",
            "{$barang->kode}:{$statusBaru}",
            $request->input('alasan', 'Barang tidak dihapus, hanya diubah status aktif/nonaktif')
        );

        $label = $barang->aktif ? 'diaktifkan kembali' : 'dinonaktifkan';

        return redirect()->route('barang.index')
            ->with('success', "Barang '{$barang->nama}' berhasil {$label} (data histori tetap terjaga).");
    }
}
