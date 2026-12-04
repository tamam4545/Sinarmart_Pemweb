@extends('layouts.app')

@section('title', 'Dashboard Pemilik - Toko Sinar Mart')

@section('content')
<div class="space-y-6">
    <div class="flex flex-col gap-4 sm:flex-row sm:items-center sm:justify-between">
        <div>
            <h1 class="text-2xl font-extrabold text-slate-900">Dashboard Pemilik &amp; Laporan Usaha</h1>
            <p class="text-sm text-slate-500">Ringkasan penjualan, laba kotor per produk, stok menipis, serta antrean verifikasi.</p>
        </div>
        <div class="flex flex-wrap items-center gap-2">
            <form method="GET" action="{{ route('pemilik.dashboard') }}" class="flex items-center gap-2">
                <select name="periode" onchange="this.form.submit()"
                        class="rounded-xl border border-slate-300 bg-white px-3 py-2 text-xs font-semibold text-slate-700 focus:border-emerald-600 focus:outline-none">
                    <option value="semua" @selected($periode === 'semua')>Semua Waktu</option>
                    <option value="harian" @selected($periode === 'harian')>Hari Ini</option>
                    <option value="mingguan" @selected($periode === 'mingguan')>7 Hari Terakhir</option>
                    <option value="bulanan" @selected($periode === 'bulanan')>Bulan Ini</option>
                </select>
            </form>
            <a href="{{ route('pemilik.laporan.ekspor', ['periode' => $periode]) }}"
               class="inline-flex items-center rounded-xl bg-sky-700 px-3.5 py-2 text-xs font-bold text-white shadow-sm hover:bg-sky-800">
                Ekspor Laporan (.txt)
            </a>
        </div>
    </div>

    {{-- KPI Cards --}}
    <div class="grid grid-cols-1 gap-4 sm:grid-cols-2 lg:grid-cols-4">
        <div class="rounded-2xl border border-slate-200 bg-white p-5 shadow-sm">
            <p class="text-xs font-semibold uppercase tracking-wide text-slate-500">Penjualan ({{ ucfirst($periode) }})</p>
            <p class="mt-2 text-2xl font-extrabold text-sky-700">Rp {{ number_format($ringkasan['total_omzet'], 0, ',', '.') }}</p>
            <p class="mt-1 text-xs text-slate-500">
                Hari ini: <span class="font-semibold text-slate-700">Rp {{ number_format($ringkasan['penjualan_hari_ini'], 0, ',', '.') }}</span>
                ({{ $ringkasan['transaksi_hari_ini'] }} trx)
            </p>
        </div>

        <div class="rounded-2xl border border-slate-200 bg-white p-5 shadow-sm">
            <p class="text-xs font-semibold uppercase tracking-wide text-slate-500">Estimasi Laba Kotor</p>
            <p class="mt-2 text-2xl font-extrabold text-emerald-700">Rp {{ number_format($ringkasan['laba_kotor_bersih'], 0, ',', '.') }}</p>
            <p class="mt-1 text-xs text-slate-500">
                Kerugian retur rusak: <span class="font-semibold text-rose-600">-Rp {{ number_format($ringkasan['kerugian_retur'], 0, ',', '.') }}</span>
            </p>
        </div>

        <div class="rounded-2xl border border-slate-200 bg-white p-5 shadow-sm">
            <p class="text-xs font-semibold uppercase tracking-wide text-slate-500">Transaksi Valid</p>
            <p class="mt-2 text-2xl font-extrabold text-slate-900">{{ $ringkasan['jumlah_transaksi'] }} Transaksi</p>
            <p class="mt-1 text-xs text-slate-500">
                Ditandai duplikat: <span class="font-semibold text-amber-700">{{ $ringkasan['jumlah_duplikat'] }}</span>
                @if ($ringkasan['jumlah_kandidat_duplikat'] > 0)
                    &middot; <a href="{{ route('transaksi.index') }}" class="font-bold text-rose-600 underline">{{ $ringkasan['jumlah_kandidat_duplikat'] }} perlu ditinjau</a>
                @endif
            </p>
        </div>

        <div class="rounded-2xl border border-slate-200 bg-white p-5 shadow-sm">
            <p class="text-xs font-semibold uppercase tracking-wide text-slate-500">Menunggu Keputusan</p>
            <p class="mt-2 text-2xl font-extrabold text-amber-600">
                {{ $ringkasan['penerimaan_menunggu']->count() + $ringkasan['retur_menunggu']->count() }} Dokumen
            </p>
            <p class="mt-1 text-xs text-slate-500">
                Penerimaan: {{ $ringkasan['penerimaan_menunggu']->count() }} &middot;
                Retur: {{ $ringkasan['retur_menunggu']->count() }} &middot;
                Stok menipis: {{ $ringkasan['stok_menipis']->count() }}
            </p>
        </div>
    </div>

    {{-- Komposisi Metode Bayar & Grafik Barang Terlaris --}}
    <div class="grid grid-cols-1 gap-6 lg:grid-cols-12">
        <div class="lg:col-span-5 rounded-2xl border border-slate-200 bg-white p-5 shadow-sm space-y-4">
            <h2 class="text-base font-bold text-slate-900">Barang Terlaris</h2>
            @php
                $maxQty = collect($ringkasan['barang_terlaris'])->max('qty_terjual') ?: 1;
            @endphp
            @forelse ($ringkasan['barang_terlaris'] as $item)
                <div class="space-y-1">
                    <div class="flex justify-between text-xs font-semibold">
                        <span class="text-slate-800">{{ $item['kode'] }} &mdash; {{ $item['nama'] }}</span>
                        <span class="text-emerald-700">{{ $item['qty_terjual'] }} terjual</span>
                    </div>
                    <div class="h-2.5 w-full rounded-full bg-slate-100 overflow-hidden">
                        <div class="h-full rounded-full bg-emerald-600" style="width: {{ round(($item['qty_terjual'] / $maxQty) * 100) }}%"></div>
                    </div>
                </div>
            @empty
                <p class="text-xs text-slate-500">Belum ada data penjualan pada periode ini.</p>
            @endforelse

            <div class="border-t border-slate-100 pt-4 space-y-2">
                <h3 class="text-xs font-bold uppercase tracking-wide text-slate-500">Komposisi Metode Pembayaran</h3>
                <div class="grid grid-cols-3 gap-2 text-center text-xs">
                    <div class="rounded-xl bg-slate-50 p-2.5">
                        <span class="block text-slate-500">Tunai</span>
                        <span class="font-bold text-slate-900">Rp {{ number_format($ringkasan['komposisi_metode']['tunai'], 0, ',', '.') }}</span>
                    </div>
                    <div class="rounded-xl bg-slate-50 p-2.5">
                        <span class="block text-slate-500">QRIS</span>
                        <span class="font-bold text-slate-900">Rp {{ number_format($ringkasan['komposisi_metode']['qris'], 0, ',', '.') }}</span>
                    </div>
                    <div class="rounded-xl bg-slate-50 p-2.5">
                        <span class="block text-slate-500">Transfer</span>
                        <span class="font-bold text-slate-900">Rp {{ number_format($ringkasan['komposisi_metode']['transfer'], 0, ',', '.') }}</span>
                    </div>
                </div>
                <p class="text-xs text-slate-500">
                    Total utang dagang belum lunas:
                    <a href="{{ route('pengadaan.index', ['tab' => 'utang']) }}" class="font-bold text-rose-600 underline">
                        Rp {{ number_format($ringkasan['utang_belum_lunas'], 0, ',', '.') }}
                    </a>
                </p>
            </div>
        </div>

        <div class="lg:col-span-7 rounded-2xl border border-slate-200 bg-white p-5 shadow-sm">
            <div class="flex items-center justify-between mb-3">
                <h2 class="text-base font-bold text-slate-900">Laba Kotor Per Produk</h2>
                <span class="text-xs text-slate-500">Dihitung dari harga beli historis &amp; omzet setelah diskon</span>
            </div>
            <div class="overflow-x-auto">
                <table class="min-w-full divide-y divide-slate-200 text-xs">
                    <thead class="bg-slate-50 text-left font-bold text-slate-600">
                        <tr>
                            <th class="px-3 py-2">Produk</th>
                            <th class="px-3 py-2 text-right">Qty</th>
                            <th class="px-3 py-2 text-right">Margin/Unit</th>
                            <th class="px-3 py-2 text-right">Omzet</th>
                            <th class="px-3 py-2 text-right">Modal</th>
                            <th class="px-3 py-2 text-right">Laba Kotor</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-slate-100">
                        @forelse ($ringkasan['laba_per_produk'] as $row)
                            <tr class="hover:bg-slate-50">
                                <td class="px-3 py-2 font-semibold text-slate-800">{{ $row['kode'] }} &middot; {{ $row['nama'] }}</td>
                                <td class="px-3 py-2 text-right">{{ $row['qty_terjual'] }}</td>
                                <td class="px-3 py-2 text-right">Rp {{ number_format($row['margin_unit'], 0, ',', '.') }}</td>
                                <td class="px-3 py-2 text-right">Rp {{ number_format($row['total_omzet'], 0, ',', '.') }}</td>
                                <td class="px-3 py-2 text-right">Rp {{ number_format($row['total_modal'], 0, ',', '.') }}</td>
                                <td class="px-3 py-2 text-right font-bold text-emerald-700">Rp {{ number_format($row['laba_kotor'], 0, ',', '.') }}</td>
                            </tr>
                        @empty
                            <tr>
                                <td colspan="6" class="px-3 py-6 text-center text-slate-500">Belum ada penjualan tercatat pada periode ini.</td>
                            </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
        </div>
    </div>

    {{-- Stok Menipis & Antrean Verifikasi --}}
    <div class="grid grid-cols-1 gap-6 lg:grid-cols-2">
        <div class="rounded-2xl border border-amber-200 bg-white p-5 shadow-sm">
            <div class="flex items-center justify-between mb-3">
                <h2 class="text-base font-bold text-slate-900">Peringatan Stok Menipis</h2>
                <a href="{{ route('barang.index', ['filter' => 'menipis']) }}" class="text-xs font-bold text-emerald-700 hover:underline">Kelola Barang &rarr;</a>
            </div>
            <div class="overflow-x-auto">
                <table class="min-w-full divide-y divide-slate-200 text-xs">
                    <thead class="bg-amber-50 text-left font-bold text-amber-900">
                        <tr>
                            <th class="px-3 py-2">Kode</th>
                            <th class="px-3 py-2">Nama Barang</th>
                            <th class="px-3 py-2 text-right">Stok</th>
                            <th class="px-3 py-2 text-right">Minimum</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-slate-100">
                        @forelse ($ringkasan['stok_menipis'] as $b)
                            <tr>
                                <td class="px-3 py-2 font-mono font-bold text-slate-700">{{ $b->kode }}</td>
                                <td class="px-3 py-2 font-semibold text-slate-800">{{ $b->nama }}</td>
                                <td class="px-3 py-2 text-right font-bold text-rose-600">{{ $b->stok }} {{ $b->satuan }}</td>
                                <td class="px-3 py-2 text-right text-slate-600">{{ $b->stok_minimum }}</td>
                            </tr>
                        @empty
                            <tr>
                                <td colspan="4" class="px-3 py-5 text-center text-slate-500">Semua barang berada di atas batas minimum stok.</td>
                            </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
        </div>

        <div class="rounded-2xl border border-slate-200 bg-white p-5 shadow-sm space-y-4">
            <div class="flex items-center justify-between">
                <h2 class="text-base font-bold text-slate-900">Penerimaan &amp; Retur Menunggu Verifikasi</h2>
                <a href="{{ route('pengadaan.index', ['tab' => 'verifikasi']) }}" class="text-xs font-bold text-emerald-700 hover:underline">Buka Verifikasi &rarr;</a>
            </div>

            @if ($ringkasan['penerimaan_menunggu']->isNotEmpty())
                <div class="space-y-2">
                    <p class="text-xs font-bold text-slate-500 uppercase">Penerimaan Barang</p>
                    @foreach ($ringkasan['penerimaan_menunggu'] as $p)
                        <div class="flex items-center justify-between rounded-xl border border-amber-200 bg-amber-50/70 px-3.5 py-2.5 text-xs">
                            <div>
                                <span class="font-bold text-slate-900">{{ $p->no_faktur }}</span>
                                <span class="text-slate-600">&middot; {{ $p->pemasok?->nama }}</span>
                                <p class="text-slate-500 mt-0.5">{{ $p->catatan_penerimaan ?: 'Menunggu verifikasi pemilik' }}</p>
                            </div>
                            <a href="{{ route('pengadaan.index', ['tab' => 'verifikasi']) }}"
                               class="shrink-0 rounded-lg bg-emerald-700 px-3 py-1.5 font-bold text-white hover:bg-emerald-800">
                                Verifikasi
                            </a>
                        </div>
                    @endforeach
                </div>
            @endif

            @if ($ringkasan['retur_menunggu']->isNotEmpty())
                <div class="space-y-2">
                    <p class="text-xs font-bold text-slate-500 uppercase">Retur Pelanggan</p>
                    @foreach ($ringkasan['retur_menunggu'] as $r)
                        <div class="flex items-center justify-between rounded-xl border border-sky-200 bg-sky-50/70 px-3.5 py-2.5 text-xs">
                            <div>
                                <span class="font-bold text-slate-900">{{ $r->no_retur }}</span>
                                <span class="text-slate-600">&middot; {{ $r->barang?->nama }} ({{ $r->jumlah }}x)</span>
                                <p class="text-slate-500 mt-0.5">Alasan: {{ $r->alasan }}</p>
                            </div>
                            <a href="{{ route('retur.index') }}"
                               class="shrink-0 rounded-lg bg-sky-700 px-3 py-1.5 font-bold text-white hover:bg-sky-800">
                                Tinjau
                            </a>
                        </div>
                    @endforeach
                </div>
            @endif

            @if ($ringkasan['penerimaan_menunggu']->isEmpty() && $ringkasan['retur_menunggu']->isEmpty())
                <p class="text-xs text-slate-500 py-4 text-center">Tidak ada penerimaan atau retur yang menunggu persetujuan.</p>
            @endif
        </div>
    </div>
</div>
@endsection
