@extends('layouts.app')

@section('title', 'Kelola Data Barang & Stok - Toko Sinar Mart')

@section('content')
@php
    $isPemilik = auth()->user()?->hasRole('pemilik');
@endphp

<div class="space-y-6">
    <div class="flex flex-col gap-3 sm:flex-row sm:items-center sm:justify-between">
        <div>
            <h1 class="text-2xl font-extrabold text-slate-900">Kelola Data Barang &amp; Stok</h1>
            <p class="text-sm text-slate-500">
                Kode barang unik. Barang tidak pernah dihapus (hanya dinonaktifkan).
                @if ($jumlahMenipis > 0)
                    <span class="font-bold text-amber-700">{{ $jumlahMenipis }} barang sedang menipis!</span>
                @endif
            </p>
        </div>
        <a href="{{ route('pengadaan.index') }}"
           class="inline-flex items-center rounded-xl bg-sky-700 px-4 py-2 text-xs font-bold text-white shadow-sm hover:bg-sky-800">
            Pengadaan PO &amp; Penerimaan Barang &rarr;
        </a>
    </div>

    <div class="grid grid-cols-1 gap-6 lg:grid-cols-12">
        {{-- Form Tambah Barang --}}
        <div class="lg:col-span-4 rounded-2xl border border-slate-200 bg-white p-5 shadow-sm h-fit">
            <h2 class="text-base font-bold text-slate-900 mb-4">Daftarkan Barang Baru</h2>
            <form method="POST" action="{{ route('barang.store') }}" class="space-y-3 text-xs">
                @csrf
                <div class="grid grid-cols-2 gap-3">
                    <div>
                        <label class="block font-bold text-slate-700 mb-1">Kode Barcode</label>
                        <input type="text" name="kode" value="{{ old('kode') }}" required placeholder="B006"
                               class="w-full rounded-xl border border-slate-300 px-3 py-2 focus:border-emerald-600 focus:outline-none">
                    </div>
                    <div>
                        <label class="block font-bold text-slate-700 mb-1">Satuan</label>
                        <input type="text" name="satuan" value="{{ old('satuan') }}" required placeholder="botol / kantong"
                               class="w-full rounded-xl border border-slate-300 px-3 py-2 focus:border-emerald-600 focus:outline-none">
                    </div>
                </div>
                <div>
                    <label class="block font-bold text-slate-700 mb-1">Nama Barang</label>
                    <input type="text" name="nama" value="{{ old('nama') }}" required placeholder="Contoh: Kopi Bubuk 150g"
                           class="w-full rounded-xl border border-slate-300 px-3 py-2 focus:border-emerald-600 focus:outline-none">
                </div>
                <div>
                    <label class="block font-bold text-slate-700 mb-1">Kategori</label>
                    <select name="kategori" class="w-full rounded-xl border border-slate-300 px-3 py-2 focus:border-emerald-600 focus:outline-none">
                        @foreach ($kategoriOptions as $kat)
                            <option value="{{ $kat }}" @selected(old('kategori') === $kat)>{{ $kat }}</option>
                        @endforeach
                    </select>
                </div>
                <div class="grid grid-cols-2 gap-3">
                    <div>
                        <label class="block font-bold text-slate-700 mb-1">Harga Beli (Rp)</label>
                        <input type="number" name="harga_beli" value="{{ old('harga_beli') }}" required min="0" step="100"
                               class="w-full rounded-xl border border-slate-300 px-3 py-2 focus:border-emerald-600 focus:outline-none">
                    </div>
                    <div>
                        <label class="block font-bold text-slate-700 mb-1">Harga Jual (Rp)</label>
                        <input type="number" name="harga_jual" value="{{ old('harga_jual') }}" required min="0" step="100"
                               class="w-full rounded-xl border border-slate-300 px-3 py-2 focus:border-emerald-600 focus:outline-none">
                    </div>
                </div>
                <div class="grid grid-cols-2 gap-3">
                    <div>
                        <label class="block font-bold text-slate-700 mb-1">Stok Awal</label>
                        <input type="number" name="stok" value="{{ old('stok', 0) }}" required min="0"
                               class="w-full rounded-xl border border-slate-300 px-3 py-2 focus:border-emerald-600 focus:outline-none">
                    </div>
                    <div>
                        <label class="block font-bold text-slate-700 mb-1">Stok Minimum</label>
                        <input type="number" name="stok_minimum" value="{{ old('stok_minimum', 10) }}" required min="0"
                               class="w-full rounded-xl border border-slate-300 px-3 py-2 focus:border-emerald-600 focus:outline-none">
                    </div>
                </div>
                @if ($isPemilik)
                    <div>
                        <label class="block font-bold text-slate-700 mb-1">Alasan (wajib jika harga jual &lt; harga beli)</label>
                        <input type="text" name="alasan_harga" value="{{ old('alasan_harga') }}" placeholder="Opsional: promo khusus"
                               class="w-full rounded-xl border border-slate-300 px-3 py-2 focus:border-emerald-600 focus:outline-none">
                    </div>
                @endif
                <button type="submit"
                        class="w-full rounded-xl bg-emerald-700 px-4 py-2.5 font-bold text-white hover:bg-emerald-800 shadow-sm">
                    Simpan Barang Baru
                </button>
            </form>
        </div>

        {{-- Daftar Barang --}}
        <div class="lg:col-span-8 space-y-4">
            <div class="rounded-2xl border border-slate-200 bg-white p-4 shadow-sm">
                <form method="GET" action="{{ route('barang.index') }}" class="flex flex-wrap items-center gap-2 text-xs">
                    <input type="text" name="q" value="{{ $q }}" placeholder="Cari kode, nama, atau kategori..."
                           class="flex-1 min-w-[200px] rounded-xl border border-slate-300 px-3 py-2 focus:border-emerald-600 focus:outline-none">
                    <select name="filter" class="rounded-xl border border-slate-300 px-3 py-2 font-semibold text-slate-700">
                        <option value="semua" @selected($filter === 'semua')>Semua Status</option>
                        <option value="menipis" @selected($filter === 'menipis')>Stok Menipis (&le; Min)</option>
                        <option value="aktif" @selected($filter === 'aktif')>Hanya Aktif</option>
                        <option value="nonaktif" @selected($filter === 'nonaktif')>Hanya Nonaktif</option>
                    </select>
                    <button type="submit" class="rounded-xl bg-emerald-700 px-4 py-2 font-bold text-white hover:bg-emerald-800">Filter</button>
                    @if ($q !== '' || $filter !== 'semua')
                        <a href="{{ route('barang.index') }}" class="rounded-xl border border-slate-300 px-3 py-2 font-semibold text-slate-600 hover:bg-slate-50">Reset</a>
                    @endif
                </form>
            </div>

            <div class="rounded-2xl border border-slate-200 bg-white shadow-sm overflow-hidden">
                <div class="overflow-x-auto">
                    <table class="min-w-full divide-y divide-slate-200 text-xs">
                        <thead class="bg-slate-50 text-left font-bold text-slate-600">
                            <tr>
                                <th class="px-4 py-3">Kode</th>
                                <th class="px-4 py-3">Nama &amp; Kategori</th>
                                <th class="px-4 py-3 text-right">Harga Beli</th>
                                <th class="px-4 py-3 text-right">Harga Jual</th>
                                <th class="px-4 py-3 text-right">Stok / Min</th>
                                <th class="px-4 py-3">Status</th>
                                <th class="px-4 py-3 text-right">Aksi</th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-slate-100">
                            @forelse ($barangList as $b)
                                <tr class="{{ $b->isStokMenipis() ? 'bg-amber-50/50' : '' }} hover:bg-slate-50">
                                    <td class="px-4 py-3 font-mono font-bold text-slate-800">{{ $b->kode }}</td>
                                    <td class="px-4 py-3">
                                        <span class="block font-bold text-slate-900">{{ $b->nama }}</span>
                                        <span class="text-slate-500">{{ $b->kategori }} &middot; {{ $b->satuan }}</span>
                                    </td>
                                    <td class="px-4 py-3 text-right">Rp {{ number_format($b->harga_beli, 0, ',', '.') }}</td>
                                    <td class="px-4 py-3 text-right font-semibold text-emerald-800">Rp {{ number_format($b->harga_jual, 0, ',', '.') }}</td>
                                    <td class="px-4 py-3 text-right">
                                        <span class="font-bold {{ $b->isStokMenipis() ? 'text-rose-600' : 'text-slate-800' }}">
                                            {{ $b->stok }}
                                        </span>
                                        <span class="text-slate-400">/ {{ $b->stok_minimum }}</span>
                                        @if ($b->isStokMenipis())
                                            <span class="block text-[10px] font-bold text-amber-700">MENIPIS!</span>
                                        @endif
                                    </td>
                                    <td class="px-4 py-3">
                                        @if ($b->aktif)
                                            <span class="inline-flex rounded-full bg-emerald-100 px-2 py-0.5 font-bold text-emerald-800">Aktif</span>
                                        @else
                                            <span class="inline-flex rounded-full bg-slate-200 px-2 py-0.5 font-bold text-slate-600">Nonaktif</span>
                                        @endif
                                    </td>
                                    <td class="px-4 py-3 text-right space-x-1 whitespace-nowrap">
                                        <button type="button"
                                                onclick='openEditModal(@json($b))'
                                                class="rounded-lg border border-slate-300 px-2.5 py-1 font-semibold text-slate-700 hover:bg-slate-100">
                                            Ubah
                                        </button>
                                        <form method="POST" action="{{ route('barang.toggle-status', $b->kode) }}" class="inline">
                                            @csrf
                                            @method('PATCH')
                                            <button type="submit"
                                                    class="rounded-lg px-2.5 py-1 font-semibold text-white {{ $b->aktif ? 'bg-amber-600 hover:bg-amber-700' : 'bg-emerald-700 hover:bg-emerald-800' }}">
                                                {{ $b->aktif ? 'Nonaktifkan' : 'Aktifkan' }}
                                            </button>
                                        </form>
                                    </td>
                                </tr>
                            @empty
                                <tr>
                                    <td colspan="7" class="px-4 py-8 text-center text-slate-500">Tidak ada data barang yang sesuai filter.</td>
                                </tr>
                            @endforelse
                        </tbody>
                    </table>
                </div>
            </div>
        </div>
    </div>
</div>

{{-- Modal Edit Barang --}}
<div id="editModal" class="fixed inset-0 z-50 hidden items-center justify-center bg-slate-900/50 p-4">
    <div class="w-full max-w-lg rounded-2xl bg-white p-6 shadow-xl">
        <div class="flex items-center justify-between mb-4">
            <h3 class="text-base font-bold text-slate-900">Ubah Barang &amp; Harga (<span id="editKodeTitle"></span>)</h3>
            <button type="button" onclick="closeEditModal()" class="text-slate-400 hover:text-slate-700 font-bold">&times;</button>
        </div>
        <form id="editForm" method="POST" class="space-y-3 text-xs">
            @csrf
            @method('PUT')
            <div class="grid grid-cols-2 gap-3">
                <div>
                    <label class="block font-bold text-slate-700 mb-1">Nama Barang</label>
                    <input type="text" name="nama" id="editNama" required class="w-full rounded-xl border border-slate-300 px-3 py-2">
                </div>
                <div>
                    <label class="block font-bold text-slate-700 mb-1">Satuan</label>
                    <input type="text" name="satuan" id="editSatuan" required class="w-full rounded-xl border border-slate-300 px-3 py-2">
                </div>
            </div>
            <div>
                <label class="block font-bold text-slate-700 mb-1">Kategori</label>
                <select name="kategori" id="editKategori" class="w-full rounded-xl border border-slate-300 px-3 py-2">
                    @foreach ($kategoriOptions as $kat)
                        <option value="{{ $kat }}">{{ $kat }}</option>
                    @endforeach
                </select>
            </div>
            <div class="grid grid-cols-2 gap-3">
                <div>
                    <label class="block font-bold text-slate-700 mb-1">Harga Beli (Rp)</label>
                    <input type="number" name="harga_beli" id="editBeli" required min="0" step="100" class="w-full rounded-xl border border-slate-300 px-3 py-2">
                </div>
                <div>
                    <label class="block font-bold text-slate-700 mb-1">Harga Jual (Rp)</label>
                    <input type="number" name="harga_jual" id="editJual" required min="0" step="100" class="w-full rounded-xl border border-slate-300 px-3 py-2">
                </div>
            </div>
            <div class="grid grid-cols-2 gap-3">
                <div>
                    <label class="block font-bold text-slate-700 mb-1">Stok</label>
                    <input type="number" name="stok" id="editStok" required min="0" class="w-full rounded-xl border border-slate-300 px-3 py-2">
                </div>
                <div>
                    <label class="block font-bold text-slate-700 mb-1">Stok Minimum</label>
                    <input type="number" name="stok_minimum" id="editMin" required min="0" class="w-full rounded-xl border border-slate-300 px-3 py-2">
                </div>
            </div>
            <div>
                <label class="block font-bold text-slate-700 mb-1">Alasan Perubahan (dicatat di Jejak Perubahan)</label>
                <input type="text" name="alasan_ubah" placeholder="Contoh: Penyesuaian harga pasar / batas min" class="w-full rounded-xl border border-slate-300 px-3 py-2">
            </div>
            <div class="flex justify-end gap-2 pt-2">
                <button type="button" onclick="closeEditModal()" class="rounded-xl border border-slate-300 px-4 py-2 font-semibold text-slate-700">Batal</button>
                <button type="submit" class="rounded-xl bg-emerald-700 px-4 py-2 font-bold text-white hover:bg-emerald-800">Simpan Perubahan</button>
            </div>
        </form>
    </div>
</div>
@endsection

@push('scripts')
<script>
function openEditModal(barang) {
    document.getElementById('editKodeTitle').textContent = barang.kode;
    document.getElementById('editForm').action = "{{ url('/barang') }}/" + encodeURIComponent(barang.kode);
    document.getElementById('editNama').value = barang.nama;
    document.getElementById('editSatuan').value = barang.satuan;
    document.getElementById('editKategori').value = barang.kategori;
    document.getElementById('editBeli').value = barang.harga_beli;
    document.getElementById('editJual').value = barang.harga_jual;
    document.getElementById('editStok').value = barang.stok;
    document.getElementById('editMin').value = barang.stok_minimum;
    const modal = document.getElementById('editModal');
    modal.classList.remove('hidden');
    modal.classList.add('flex');
}
function closeEditModal() {
    const modal = document.getElementById('editModal');
    modal.classList.add('hidden');
    modal.classList.remove('flex');
}
</script>
@endpush
