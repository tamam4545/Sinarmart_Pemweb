@extends('layouts.app')

@section('title', 'Retur Barang Pelanggan - Toko Sinar Mart')

@section('content')
@php
    $isPemilik = auth()->user()?->hasRole('pemilik');
@endphp

<div class="space-y-6">
    <div class="flex flex-col gap-2 sm:flex-row sm:items-center sm:justify-between">
        <div>
            <h1 class="text-2xl font-extrabold text-slate-900">Retur Barang Pelanggan</h1>
            <p class="text-sm text-slate-500">
                Retur wajib menyertakan nomor struk sah dan maksimal 2 hari setelah transaksi (Aturan 6 &amp; 7).
                Barang rusak tidak dikembalikan ke stok jual dan dicatat sebagai kerugian.
            </p>
        </div>
        <div class="rounded-xl border border-rose-200 bg-rose-50 px-4 py-2 text-xs font-bold text-rose-800">
            Total Biaya Kerusakan Disetujui: Rp {{ number_format($totalBiayaKerusakan, 0, ',', '.') }}
        </div>
    </div>

    <div class="grid grid-cols-1 gap-6 lg:grid-cols-12">
        {{-- Form Ajukan Retur --}}
        <div class="lg:col-span-4 rounded-2xl border border-slate-200 bg-white p-5 shadow-sm h-fit space-y-4">
            <h2 class="text-base font-bold text-slate-900">Ajukan Retur Pelanggan</h2>

            <form method="POST" action="{{ route('retur.store') }}" class="space-y-3 text-xs">
                @csrf
                <div>
                    <label class="block font-bold text-slate-700 mb-1">No. Struk Transaksi</label>
                    <div class="flex gap-2">
                        <input type="text" name="no_transaksi" id="noStrukInput" value="{{ old('no_transaksi') }}" required
                               placeholder="TRX-20261205-0007"
                               class="flex-1 rounded-xl border border-slate-300 px-3 py-2 focus:border-emerald-600 focus:outline-none">
                        <button type="button" onclick="cekStrukRetur()"
                                class="rounded-xl bg-sky-700 px-3 py-2 font-bold text-white hover:bg-sky-800">
                            Cek Struk
                        </button>
                    </div>
                    <p id="infoStrukMsg" class="mt-1 text-[11px] text-slate-500">
                        Klik Cek Struk untuk memuat daftar barang pada struk.
                    </p>
                </div>

                <div>
                    <label class="block font-bold text-slate-700 mb-1">Pilih Barang pada Struk</label>
                    <select name="kode_barang" id="kodeBarangRetur" required
                            class="w-full rounded-xl border border-slate-300 px-3 py-2">
                        <option value="">-- Cek struk terlebih dahulu --</option>
                    </select>
                </div>

                <div class="grid grid-cols-2 gap-3">
                    <div>
                        <label class="block font-bold text-slate-700 mb-1">Jumlah Retur</label>
                        <input type="number" name="jumlah" value="{{ old('jumlah', 1) }}" min="1" required
                               class="w-full rounded-xl border border-slate-300 px-3 py-2">
                    </div>
                    <div>
                        <label class="block font-bold text-slate-700 mb-1">Tindakan</label>
                        <select name="tindakan" class="w-full rounded-xl border border-slate-300 px-3 py-2">
                            <option value="uang_kembali" @selected(old('tindakan') === 'uang_kembali')>Uang Kembali</option>
                            <option value="tukar_barang" @selected(old('tindakan') === 'tukar_barang')>Tukar Barang</option>
                        </select>
                    </div>
                </div>

                <label class="flex items-start gap-2 rounded-xl border border-slate-200 bg-slate-50 p-3">
                    <input type="checkbox" name="layak_jual" value="1" @checked(old('layak_jual')) class="mt-0.5 rounded border-slate-300 text-emerald-700">
                    <span>
                        <strong class="block text-slate-800">Barang Masih Layak Jual Kembali</strong>
                        <span class="text-slate-500">Kosongkan jika barang rusak/bocor/kedaluwarsa agar tidak masuk ke stok jual.</span>
                    </span>
                </label>

                <div>
                    <label class="block font-bold text-slate-700 mb-1">Alasan Retur</label>
                    <textarea name="alasan" rows="2" required placeholder="Contoh: Botol bocor / salah beli"
                              class="w-full rounded-xl border border-slate-300 px-3 py-2">{{ old('alasan') }}</textarea>
                </div>

                <button type="submit" class="w-full rounded-xl bg-emerald-700 px-4 py-2.5 font-bold text-white hover:bg-emerald-800">
                    Ajukan Retur ke Pemilik
                </button>
            </form>

            @if ($transaksiTerbaru->isNotEmpty())
                <div class="border-t border-slate-100 pt-3">
                    <p class="text-[11px] font-bold text-slate-500 mb-1.5">Struk Lunas Terbaru:</p>
                    <div class="flex flex-wrap gap-1.5">
                        @foreach ($transaksiTerbaru->take(4) as $t)
                            <button type="button" onclick="pilihStrukCepat('{{ $t->no_transaksi }}')"
                                    class="rounded-lg bg-slate-100 px-2 py-1 font-mono text-[11px] text-slate-700 hover:bg-emerald-100">
                                {{ $t->no_transaksi }}
                            </button>
                        @endforeach
                    </div>
                </div>
            @endif
        </div>

        {{-- Tabel Retur --}}
        <div class="lg:col-span-8 rounded-2xl border border-slate-200 bg-white shadow-sm overflow-hidden">
            <div class="border-b border-slate-200 px-5 py-3.5">
                <h2 class="text-base font-bold text-slate-900">Daftar Nota &amp; Persetujuan Retur Pelanggan</h2>
            </div>
            <div class="overflow-x-auto">
                <table class="min-w-full divide-y divide-slate-200 text-xs">
                    <thead class="bg-slate-50 text-left font-bold text-slate-600">
                        <tr>
                            <th class="px-4 py-3">No. Retur &amp; Struk</th>
                            <th class="px-4 py-3">Barang</th>
                            <th class="px-4 py-3">Kondisi &amp; Tindakan</th>
                            <th class="px-4 py-3 text-right">Biaya Kerusakan</th>
                            <th class="px-4 py-3">Status</th>
                            <th class="px-4 py-3 text-right">Verifikasi Pemilik</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-slate-100">
                        @forelse ($returList as $r)
                            <tr>
                                <td class="px-4 py-3">
                                    <span class="font-mono font-bold text-slate-900">{{ $r->no_retur }}</span>
                                    <span class="block text-slate-500">Struk: {{ $r->transaksi?->no_transaksi }}</span>
                                    <span class="block text-[11px] text-slate-400">{{ $r->tanggal?->format('d/m/Y H:i') }}</span>
                                </td>
                                <td class="px-4 py-3">
                                    <span class="font-bold text-slate-800">{{ $r->barang?->nama ?? $r->kode_barang }}</span>
                                    <span class="block text-slate-500">Qty: {{ $r->jumlah }} &middot; "{{ $r->alasan }}"</span>
                                </td>
                                <td class="px-4 py-3">
                                    <span class="inline-flex rounded-full px-2 py-0.5 font-bold {{ $r->layak_jual ? 'bg-sky-100 text-sky-800' : 'bg-rose-100 text-rose-800' }}">
                                        {{ $r->layak_jual ? 'Layak Jual' : 'Rusak / Tidak Layak' }}
                                    </span>
                                    <span class="block mt-1 text-slate-600">{{ $r->tindakan === 'uang_kembali' ? 'Uang Kembali' : 'Tukar Barang' }}</span>
                                </td>
                                <td class="px-4 py-3 text-right font-bold {{ $r->biaya_kerusakan > 0 ? 'text-rose-700' : 'text-slate-500' }}">
                                    Rp {{ number_format($r->biaya_kerusakan, 0, ',', '.') }}
                                </td>
                                <td class="px-4 py-3">
                                    <span class="inline-flex rounded-full px-2.5 py-0.5 font-bold
                                        {{ $r->status === 'disetujui' ? 'bg-emerald-100 text-emerald-800' : ($r->status === 'ditolak' ? 'bg-rose-100 text-rose-800' : 'bg-amber-100 text-amber-800') }}">
                                        {{ ucfirst($r->status) }}
                                    </span>
                                    @if ($r->penyetuju)
                                        <span class="block text-[11px] text-slate-400 mt-0.5">{{ $r->penyetuju->nama }}</span>
                                    @endif
                                </td>
                                <td class="px-4 py-3 text-right whitespace-nowrap">
                                    @if ($isPemilik && $r->status === 'menunggu')
                                        <form method="POST" action="{{ route('retur.verifikasi', $r) }}" class="inline">
                                            @csrf
                                            <input type="hidden" name="keputusan" value="setuju">
                                            <input type="hidden" name="catatan_verifikasi" value="Disetujui pemilik">
                                            <button type="submit" class="rounded-lg bg-emerald-700 px-3 py-1.5 font-bold text-white hover:bg-emerald-800">
                                                Setujui
                                            </button>
                                        </form>
                                        <form method="POST" action="{{ route('retur.verifikasi', $r) }}" class="inline ml-1">
                                            @csrf
                                            <input type="hidden" name="keputusan" value="tolak">
                                            <input type="hidden" name="catatan_verifikasi" value="Ditolak pemilik">
                                            <button type="submit" class="rounded-lg bg-rose-600 px-3 py-1.5 font-bold text-white hover:bg-rose-700">
                                                Tolak
                                            </button>
                                        </form>
                                    @else
                                        <span class="text-slate-400">{{ $r->status === 'menunggu' ? 'Menunggu Pemilik' : ($r->catatan_verifikasi ?? 'Selesai') }}</span>
                                    @endif
                                </td>
                            </tr>
                        @empty
                            <tr>
                                <td colspan="6" class="px-4 py-8 text-center text-slate-500">Belum ada pengajuan retur.</td>
                            </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
        </div>
    </div>
</div>
@endsection

@push('scripts')
<script>
function pilihStrukCepat(no) {
    document.getElementById('noStrukInput').value = no;
    cekStrukRetur();
}

async function cekStrukRetur() {
    const no = document.getElementById('noStrukInput').value.trim();
    const info = document.getElementById('infoStrukMsg');
    const select = document.getElementById('kodeBarangRetur');
    select.innerHTML = '<option value="">Memeriksa...</option>';

    try {
        const res = await fetch(`{{ route('retur.cek-struk') }}?no_transaksi=${encodeURIComponent(no)}`);
        const data = await res.json();
        if (!res.ok || !data.found) {
            info.textContent = data.message || 'Struk tidak ditemukan.';
            info.className = 'mt-1 text-[11px] font-semibold text-rose-600';
            select.innerHTML = '<option value="">-- Struk tidak valid --</option>';
            return;
        }

        info.textContent = `Tgl: ${data.waktu} (${data.selisih_hari} hari lalu) — ${data.masih_berlaku ? 'Masih dalam batas 2 hari' : 'MELEBIHI batas 2 hari!'}`;
        info.className = `mt-1 text-[11px] font-semibold ${data.masih_berlaku ? 'text-emerald-700' : 'text-rose-600'}`;

        select.innerHTML = '';
        data.items.forEach(item => {
            const opt = document.createElement('option');
            opt.value = item.kode_barang;
            opt.textContent = `${item.kode_barang} - ${item.nama} (Qty beli: ${item.jumlah})`;
            select.appendChild(opt);
        });
    } catch (err) {
        info.textContent = 'Gagal menghubungi server saat memeriksa struk.';
        info.className = 'mt-1 text-[11px] font-semibold text-rose-600';
    }
}
</script>
@endpush
