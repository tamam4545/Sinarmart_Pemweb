@extends('layouts.app')

@section('title', 'Portal Pemasok - Toko Sinar Mart')

@section('content')
<div class="space-y-6">
    <div class="flex flex-col gap-3 sm:flex-row sm:items-center sm:justify-between">
        <div>
            <h1 class="text-2xl font-extrabold text-slate-900">Portal Pemasok ({{ $pemasok->nama }})</h1>
            <p class="text-sm text-slate-500">
                Kontak: {{ $pemasok->kontak ?? '-' }} &middot; {{ $pemasok->alamat ?? '-' }}
            </p>
        </div>

        @if (auth()->user()?->hasRole('pemilik'))
            <form method="GET" action="{{ route('pemasok.portal') }}" class="flex items-center gap-2 text-xs">
                <select name="pemasok_id" onchange="this.form.submit()" class="rounded-xl border border-slate-300 bg-white px-3 py-2 font-semibold text-slate-700">
                    @foreach ($semuaPemasok as $p)
                        <option value="{{ $p->id }}" @selected($p->id === $pemasok->id)>{{ $p->nama }}</option>
                    @endforeach
                </select>
            </form>
        @endif
    </div>

    <div class="grid grid-cols-1 gap-4 sm:grid-cols-4 text-xs">
        <div class="rounded-2xl border border-slate-200 bg-white p-4 shadow-sm">
            <span class="text-slate-500">Purchase Order Masuk</span>
            <p class="mt-1 text-xl font-extrabold text-slate-900">{{ $poList->count() }}</p>
        </div>
        <div class="rounded-2xl border border-slate-200 bg-white p-4 shadow-sm">
            <span class="text-slate-500">Faktur Penerimaan</span>
            <p class="mt-1 text-xl font-extrabold text-sky-700">{{ $penerimaanList->count() }}</p>
        </div>
        <div class="rounded-2xl border border-slate-200 bg-white p-4 shadow-sm">
            <span class="text-slate-500">Klaim Retur Barang Rusak</span>
            <p class="mt-1 text-xl font-extrabold text-amber-600">{{ $returPemasokList->count() }}</p>
        </div>
        <div class="rounded-2xl border border-rose-200 bg-white p-4 shadow-sm">
            <span class="text-slate-500">Tagihan Utang Belum Lunas</span>
            <p class="mt-1 text-xl font-extrabold text-rose-700">Rp {{ number_format($totalUtangBelumLunas, 0, ',', '.') }}</p>
        </div>
    </div>

    {{-- 1. PO Masuk --}}
    <div class="rounded-2xl border border-slate-200 bg-white shadow-sm overflow-hidden">
        <div class="border-b border-slate-200 px-5 py-3.5">
            <h2 class="text-base font-bold text-slate-900">1. Purchase Order (PO) Masuk dari Toko Sinar Mart</h2>
        </div>
        <div class="overflow-x-auto">
            <table class="min-w-full divide-y divide-slate-200 text-xs">
                <thead class="bg-slate-50 text-left font-bold text-slate-600">
                    <tr>
                        <th class="px-4 py-3">No. PO</th>
                        <th class="px-4 py-3">Tanggal</th>
                        <th class="px-4 py-3">Daftar Barang Pesanan</th>
                        <th class="px-4 py-3 text-right">Estimasi</th>
                        <th class="px-4 py-3">Status</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-slate-100">
                    @forelse ($poList as $po)
                        <tr>
                            <td class="px-4 py-3 font-mono font-bold">{{ $po->no_po }}</td>
                            <td class="px-4 py-3">{{ $po->tanggal?->format('d/m/Y') }}</td>
                            <td class="px-4 py-3">
                                @foreach ($po->details as $d)
                                    <div>{{ $d->barang?->nama ?? $d->kode_barang }} &times;{{ $d->jumlah_pesan }}</div>
                                @endforeach
                            </td>
                            <td class="px-4 py-3 text-right font-semibold">Rp {{ number_format($po->total_estimasi, 0, ',', '.') }}</td>
                            <td class="px-4 py-3"><span class="rounded-full bg-slate-100 px-2.5 py-0.5 font-bold">{{ $po->status }}</span></td>
                        </tr>
                    @empty
                        <tr><td colspan="5" class="px-4 py-6 text-center text-slate-500">Belum ada PO untuk pemasok ini.</td></tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </div>

    {{-- 2. Catatan Penerimaan & Barang Rusak/Cacat --}}
    <div class="rounded-2xl border border-slate-200 bg-white shadow-sm overflow-hidden">
        <div class="border-b border-slate-200 px-5 py-3.5">
            <h2 class="text-base font-bold text-slate-900">2. Catatan Penerimaan, Barang Cacat &amp; Status Pembayaran</h2>
        </div>
        <div class="overflow-x-auto">
            <table class="min-w-full divide-y divide-slate-200 text-xs">
                <thead class="bg-slate-50 text-left font-bold text-slate-600">
                    <tr>
                        <th class="px-4 py-3">No. Faktur</th>
                        <th class="px-4 py-3">Rincian Baik / Rusak</th>
                        <th class="px-4 py-3">Verifikasi Pemilik</th>
                        <th class="px-4 py-3">Pembayaran &amp; Jatuh Tempo</th>
                        <th class="px-4 py-3 text-right">Total Tagihan</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-slate-100">
                    @forelse ($penerimaanList as $pb)
                        <tr>
                            <td class="px-4 py-3">
                                <span class="font-mono font-bold text-slate-900">{{ $pb->no_faktur }}</span>
                                <span class="block text-slate-500">{{ $pb->tanggal?->format('d/m/Y') }}</span>
                            </td>
                            <td class="px-4 py-3">
                                @foreach ($pb->details as $d)
                                    <div>
                                        <strong>{{ $d->barang?->nama ?? $d->kode_barang }}</strong>:
                                        Faktur {{ $d->jumlah_faktur }},
                                        <span class="text-emerald-700 font-bold">Baik {{ $d->jumlah_baik }}</span>,
                                        <span class="text-rose-600 font-bold">Rusak {{ $d->jumlah_rusak }}</span>
                                        @if ($d->catatan)
                                            <span class="text-slate-500">({{ $d->catatan }})</span>
                                        @endif
                                    </div>
                                @endforeach
                            </td>
                            <td class="px-4 py-3">
                                <span class="rounded-full px-2.5 py-0.5 font-bold {{ $pb->status_verifikasi === 'disetujui' ? 'bg-emerald-100 text-emerald-800' : 'bg-amber-100 text-amber-800' }}">
                                    {{ ucfirst($pb->status_verifikasi) }}
                                </span>
                            </td>
                            <td class="px-4 py-3">
                                <span class="uppercase font-bold">{{ $pb->status_bayar }}</span>
                                &middot;
                                <span class="{{ $pb->status_lunas_utang === 'lunas' ? 'text-emerald-700 font-bold' : 'text-rose-700 font-bold' }}">
                                    {{ strtoupper(str_replace('_', ' ', $pb->status_lunas_utang)) }}
                                </span>
                                @if ($pb->jatuh_tempo)
                                    <span class="block text-slate-500">Jatuh tempo: {{ $pb->jatuh_tempo->format('d/m/Y') }}</span>
                                @endif
                            </td>
                            <td class="px-4 py-3 text-right font-bold">Rp {{ number_format($pb->total_tagihan, 0, ',', '.') }}</td>
                        </tr>
                    @empty
                        <tr><td colspan="5" class="px-4 py-6 text-center text-slate-500">Belum ada data penerimaan.</td></tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </div>

    {{-- 3. Klaim Retur Barang Rusak --}}
    <div class="rounded-2xl border border-slate-200 bg-white shadow-sm overflow-hidden">
        <div class="border-b border-slate-200 px-5 py-3.5">
            <h2 class="text-base font-bold text-slate-900">3. Klaim Retur Barang Rusak / Cacat</h2>
        </div>
        <div class="overflow-x-auto">
            <table class="min-w-full divide-y divide-slate-200 text-xs">
                <thead class="bg-slate-50 text-left font-bold text-slate-600">
                    <tr>
                        <th class="px-4 py-3">No. Klaim</th>
                        <th class="px-4 py-3">Faktur</th>
                        <th class="px-4 py-3">Barang &amp; Qty Rusak</th>
                        <th class="px-4 py-3">Catatan</th>
                        <th class="px-4 py-3">Status Klaim</th>
                        <th class="px-4 py-3 text-right">Konfirmasi Pemasok</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-slate-100">
                    @forelse ($returPemasokList as $rp)
                        <tr>
                            <td class="px-4 py-3 font-mono font-bold">{{ $rp->no_retur_pemasok }}</td>
                            <td class="px-4 py-3">{{ $rp->penerimaan?->no_faktur }}</td>
                            <td class="px-4 py-3 font-semibold text-rose-700">{{ $rp->barang?->nama }} ({{ $rp->jumlah_rusak }})</td>
                            <td class="px-4 py-3 text-slate-600">{{ $rp->catatan }}</td>
                            <td class="px-4 py-3">
                                <span class="rounded-full px-2.5 py-0.5 font-bold {{ $rp->status_klaim === 'selesai_diganti' ? 'bg-emerald-100 text-emerald-800' : 'bg-amber-100 text-amber-800' }}">
                                    {{ $rp->status_klaim }}
                                </span>
                            </td>
                            <td class="px-4 py-3 text-right">
                                @if ($rp->status_klaim !== 'selesai_diganti')
                                    <form method="POST" action="{{ route('pemasok.retur.konfirmasi', $rp) }}">
                                        @csrf
                                        <button type="submit" class="rounded-lg bg-emerald-700 px-3 py-1.5 font-bold text-white hover:bg-emerald-800">
                                            Konfirmasi Penggantian Selesai
                                        </button>
                                    </form>
                                @else
                                    <span class="text-emerald-700 font-semibold">Sudah Diganti</span>
                                @endif
                            </td>
                        </tr>
                    @empty
                        <tr><td colspan="6" class="px-4 py-6 text-center text-slate-500">Tidak ada klaim retur barang rusak.</td></tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </div>
</div>
@endsection
