@extends('layouts.app')

@section('title', 'Pengadaan PO, Penerimaan & Utang Dagang - Toko Sinar Mart')

@section('content')
@php
    $isPemilik = auth()->user()?->hasRole('pemilik');
@endphp

<div class="space-y-6">
    <div class="flex flex-col gap-3 sm:flex-row sm:items-center sm:justify-between">
        <div>
            <h1 class="text-2xl font-extrabold text-slate-900">Pengadaan PO, Penerimaan &amp; Kartu Utang Dagang</h1>
            <p class="text-sm text-slate-500">
                Penerimaan barang masuk dicatat berstatus <strong>Menunggu Verifikasi</strong>; stok bertambah hanya jumlah baik setelah disetujui Pemilik.
            </p>
        </div>
    </div>

    {{-- Tab Navigation --}}
    <div class="flex flex-wrap gap-2 border-b border-slate-200 pb-3 text-xs font-bold">
        <a href="{{ route('pengadaan.index', ['tab' => 'po']) }}"
           class="rounded-xl px-4 py-2 {{ $tab === 'po' ? 'bg-emerald-700 text-white' : 'bg-white border border-slate-200 text-slate-700 hover:bg-slate-50' }}">
            1. Purchase Order (PO)
        </a>
        <a href="{{ route('pengadaan.index', ['tab' => 'penerimaan']) }}"
           class="rounded-xl px-4 py-2 {{ $tab === 'penerimaan' ? 'bg-emerald-700 text-white' : 'bg-white border border-slate-200 text-slate-700 hover:bg-slate-50' }}">
            2. Catat Penerimaan Barang
        </a>
        <a href="{{ route('pengadaan.index', ['tab' => 'verifikasi']) }}"
           class="rounded-xl px-4 py-2 {{ $tab === 'verifikasi' ? 'bg-emerald-700 text-white' : 'bg-white border border-slate-200 text-slate-700 hover:bg-slate-50' }}">
            3. Verifikasi Pemilik &amp; Retur Pemasok
            @if ($penerimaanList->where('status_verifikasi', 'menunggu')->count() > 0)
                <span class="ml-1 rounded-full bg-amber-400 px-1.5 py-0.5 text-[10px] text-slate-900">
                    {{ $penerimaanList->where('status_verifikasi', 'menunggu')->count() }}
                </span>
            @endif
        </a>
        <a href="{{ route('pengadaan.index', ['tab' => 'utang']) }}"
           class="rounded-xl px-4 py-2 {{ $tab === 'utang' ? 'bg-emerald-700 text-white' : 'bg-white border border-slate-200 text-slate-700 hover:bg-slate-50' }}">
            4. Kartu Utang Dagang
        </a>
    </div>

    {{-- TAB 1: PURCHASE ORDER --}}
    @if ($tab === 'po')
        <div class="grid grid-cols-1 gap-6 lg:grid-cols-12">
            <div class="lg:col-span-5 rounded-2xl border border-slate-200 bg-white p-5 shadow-sm space-y-4">
                <h2 class="text-base font-bold text-slate-900">Buat Purchase Order (12 Pemasok Tetap)</h2>
                @if ($stokMenipis->isNotEmpty())
                    <div class="rounded-xl border border-amber-200 bg-amber-50 p-3 text-xs text-amber-900">
                        <span class="font-bold">Rekomendasi Pesan Ulang (Stok Menipis):</span>
                        {{ $stokMenipis->map(fn ($b) => "{$b->kode} {$b->nama} (sisa {$b->stok}/min {$b->stok_minimum})")->implode(', ') }}
                    </div>
                @endif

                <form method="POST" action="{{ route('pengadaan.po.store') }}" class="space-y-3 text-xs">
                    @csrf
                    <div>
                        <label class="block font-bold text-slate-700 mb-1">Pilih Pemasok</label>
                        <select name="pemasok_id" required class="w-full rounded-xl border border-slate-300 px-3 py-2">
                            @foreach ($pemasokList as $p)
                                <option value="{{ $p->id }}">{{ $p->nama }} (Tempo {{ $p->tempo_default_hari }} hr)</option>
                            @endforeach
                        </select>
                    </div>
                    <div>
                        <label class="block font-bold text-slate-700 mb-1">Catatan PO</label>
                        <input type="text" name="catatan" placeholder="Contoh: Restock kebutuhan mingguan"
                               class="w-full rounded-xl border border-slate-300 px-3 py-2">
                    </div>

                    <div class="space-y-2">
                        <div class="flex items-center justify-between">
                            <span class="font-bold text-slate-700">Daftar Barang Pesanan</span>
                            <button type="button" onclick="tambahBarisPo()" class="rounded-lg bg-sky-700 px-2.5 py-1 font-bold text-white">+ Baris</button>
                        </div>
                        <div id="poRows" class="space-y-2">
                            <div class="grid grid-cols-12 gap-2 po-row">
                                <select name="items[0][kode_barang]" onchange="isiHargaPo(this)" class="col-span-6 rounded-xl border border-slate-300 px-2 py-2">
                                    @foreach ($barangList as $b)
                                        <option value="{{ $b->kode }}" data-harga="{{ $b->harga_beli }}">{{ $b->kode }} - {{ $b->nama }}</option>
                                    @endforeach
                                </select>
                                <input type="number" name="items[0][jumlah_pesan]" value="10" min="1" placeholder="Qty" class="col-span-2 rounded-xl border border-slate-300 px-2 py-2">
                                <input type="number" name="items[0][harga_beli_satuan]" value="{{ $barangList->first()?->harga_beli ?? 0 }}" min="0" step="100" class="col-span-4 rounded-xl border border-slate-300 px-2 py-2">
                            </div>
                        </div>
                    </div>

                    <button type="submit" class="w-full rounded-xl bg-emerald-700 px-4 py-2.5 font-bold text-white hover:bg-emerald-800">
                        Terbitkan Purchase Order
                    </button>
                </form>
            </div>

            <div class="lg:col-span-7 rounded-2xl border border-slate-200 bg-white shadow-sm overflow-hidden">
                <div class="border-b border-slate-200 px-5 py-3.5">
                    <h2 class="text-base font-bold text-slate-900">Log Dokumen Purchase Order (PO)</h2>
                </div>
                <div class="overflow-x-auto">
                    <table class="min-w-full divide-y divide-slate-200 text-xs">
                        <thead class="bg-slate-50 text-left font-bold text-slate-600">
                            <tr>
                                <th class="px-4 py-3">No. PO</th>
                                <th class="px-4 py-3">Pemasok</th>
                                <th class="px-4 py-3">Item Pesanan</th>
                                <th class="px-4 py-3 text-right">Estimasi</th>
                                <th class="px-4 py-3">Status</th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-slate-100">
                            @foreach ($poList as $po)
                                <tr>
                                    <td class="px-4 py-3 font-mono font-bold text-slate-800">
                                        {{ $po->no_po }}
                                        <span class="block text-[11px] font-normal text-slate-500">{{ $po->tanggal?->format('d/m/Y') }}</span>
                                    </td>
                                    <td class="px-4 py-3 font-semibold text-slate-800">{{ $po->pemasok?->nama }}</td>
                                    <td class="px-4 py-3 text-slate-600">
                                        @foreach ($po->details as $d)
                                            <div>{{ $d->barang?->nama ?? $d->kode_barang }} &times;{{ $d->jumlah_pesan }}</div>
                                        @endforeach
                                        @if ($po->catatan)
                                            <span class="text-[11px] text-slate-400">{{ $po->catatan }}</span>
                                        @endif
                                    </td>
                                    <td class="px-4 py-3 text-right font-semibold">Rp {{ number_format($po->total_estimasi, 0, ',', '.') }}</td>
                                    <td class="px-4 py-3">
                                        <span class="inline-flex rounded-full px-2.5 py-0.5 font-bold {{ $po->status === 'Selesai' ? 'bg-emerald-100 text-emerald-800' : 'bg-amber-100 text-amber-800' }}">
                                            {{ $po->status }}
                                        </span>
                                    </td>
                                </tr>
                            @endforeach
                        </tbody>
                    </table>
                </div>
            </div>
        </div>

    {{-- TAB 2: CATAT PENERIMAAN --}}
    @elseif ($tab === 'penerimaan')
        <div class="rounded-2xl border border-slate-200 bg-white p-6 shadow-sm max-w-4xl">
            <h2 class="text-base font-bold text-slate-900 mb-1">Pencatatan Penerimaan Barang Masuk</h2>
            <p class="text-xs text-slate-500 mb-4">Catat jumlah faktur, jumlah kondisi baik, jumlah rusak/cacat, dan metode pembayaran (Tunai/Utang).</p>

            <form method="POST" action="{{ route('pengadaan.penerimaan.store') }}" class="space-y-4 text-xs">
                @csrf
                <div class="grid grid-cols-1 gap-4 sm:grid-cols-3">
                    <div>
                        <label class="block font-bold text-slate-700 mb-1">Referensi PO (Opsional)</label>
                        <select name="po_id" id="poSelect" onchange="pilihPoTerima()" class="w-full rounded-xl border border-slate-300 px-3 py-2">
                            <option value="">-- Tanpa PO / Langsung --</option>
                            @foreach ($poTerbuka as $po)
                                <option value="{{ $po->id }}" data-pemasok="{{ $po->pemasok_id }}" data-items='@json($po->details)'>
                                    {{ $po->no_po }} &mdash; {{ $po->pemasok?->nama }}
                                </option>
                            @endforeach
                        </select>
                    </div>
                    <div>
                        <label class="block font-bold text-slate-700 mb-1">Pemasok</label>
                        <select name="pemasok_id" id="pemasokTerima" required class="w-full rounded-xl border border-slate-300 px-3 py-2">
                            @foreach ($pemasokList as $p)
                                <option value="{{ $p->id }}">{{ $p->nama }}</option>
                            @endforeach
                        </select>
                    </div>
                    <div>
                        <label class="block font-bold text-slate-700 mb-1">No. Faktur Pembelian</label>
                        <input type="text" name="no_faktur" required value="{{ old('no_faktur', 'FKT-'.now()->format('Ymd').'-002') }}"
                               class="w-full rounded-xl border border-slate-300 px-3 py-2">
                    </div>
                </div>

                <div class="grid grid-cols-1 gap-4 sm:grid-cols-4">
                    <div>
                        <label class="block font-bold text-slate-700 mb-1">Tanggal Terima</label>
                        <input type="date" name="tanggal" required value="{{ old('tanggal', now()->toDateString()) }}"
                               class="w-full rounded-xl border border-slate-300 px-3 py-2">
                    </div>
                    <div>
                        <label class="block font-bold text-slate-700 mb-1">Status Pembayaran</label>
                        <select name="status_bayar" id="statusBayarSelect" onchange="toggleJatuhTempo()" class="w-full rounded-xl border border-slate-300 px-3 py-2">
                            <option value="utang">Utang Dagang</option>
                            <option value="tunai">Tunai (Langsung Bayar)</option>
                        </select>
                    </div>
                    <div id="jatuhTempoWrap">
                        <label class="block font-bold text-slate-700 mb-1">Jatuh Tempo</label>
                        <input type="date" name="jatuh_tempo" value="{{ old('jatuh_tempo', now()->addDays(14)->toDateString()) }}"
                               class="w-full rounded-xl border border-slate-300 px-3 py-2">
                    </div>
                    <div>
                        <label class="block font-bold text-slate-700 mb-1">Catatan Umum</label>
                        <input type="text" name="catatan_penerimaan" value="{{ old('catatan_penerimaan') }}" placeholder="Kondisi pengiriman..."
                               class="w-full rounded-xl border border-slate-300 px-3 py-2">
                    </div>
                </div>

                <div class="space-y-2 border-t border-slate-100 pt-3">
                    <div class="flex items-center justify-between">
                        <span class="font-bold text-slate-700">Rincian Barang Diterima (Baik + Rusak = Faktur)</span>
                        <button type="button" onclick="tambahBarisTerima()" class="rounded-lg bg-sky-700 px-2.5 py-1 font-bold text-white">+ Tambah Barang</button>
                    </div>
                    <div id="terimaRows" class="space-y-2">
                        <div class="grid grid-cols-12 gap-2 terima-row items-center">
                            <select name="items[0][kode_barang]" class="col-span-4 rounded-xl border border-slate-300 px-2 py-2">
                                @foreach ($barangList as $b)
                                    <option value="{{ $b->kode }}">{{ $b->kode }} - {{ $b->nama }}</option>
                                @endforeach
                            </select>
                            <input type="number" name="items[0][jumlah_faktur]" value="24" min="1" placeholder="Faktur" title="Jumlah Faktur" class="col-span-2 rounded-xl border border-slate-300 px-2 py-2">
                            <input type="number" name="items[0][jumlah_baik]" value="22" min="0" placeholder="Baik" title="Jumlah Baik" class="col-span-2 rounded-xl border border-slate-300 px-2 py-2">
                            <input type="number" name="items[0][jumlah_rusak]" value="2" min="0" placeholder="Rusak" title="Jumlah Rusak" class="col-span-1 rounded-xl border border-slate-300 px-2 py-2">
                            <input type="text" name="items[0][catatan]" placeholder="Catatan cacat..." class="col-span-3 rounded-xl border border-slate-300 px-2 py-2">
                        </div>
                    </div>
                </div>

                <button type="submit" class="rounded-xl bg-emerald-700 px-5 py-2.5 font-bold text-white hover:bg-emerald-800 shadow-sm">
                    Simpan Penerimaan (Menunggu Verifikasi Pemilik)
                </button>
            </form>
        </div>

    {{-- TAB 3: VERIFIKASI PEMILIK & RETUR PEMASOK --}}
    @elseif ($tab === 'verifikasi')
        <div class="space-y-6">
            <div class="rounded-2xl border border-slate-200 bg-white shadow-sm overflow-hidden">
                <div class="border-b border-slate-200 px-5 py-3.5">
                    <h2 class="text-base font-bold text-slate-900">Daftar Penerimaan Barang Masuk &amp; Verifikasi Pemilik</h2>
                </div>
                <div class="overflow-x-auto">
                    <table class="min-w-full divide-y divide-slate-200 text-xs">
                        <thead class="bg-slate-50 text-left font-bold text-slate-600">
                            <tr>
                                <th class="px-4 py-3">Faktur &amp; PO</th>
                                <th class="px-4 py-3">Pemasok</th>
                                <th class="px-4 py-3">Rincian Item (Faktur / Baik / Rusak)</th>
                                <th class="px-4 py-3">Status Verifikasi</th>
                                <th class="px-4 py-3 text-right">Aksi Pemilik</th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-slate-100">
                            @foreach ($penerimaanList as $pb)
                                <tr>
                                    <td class="px-4 py-3">
                                        <span class="font-mono font-bold text-slate-900">{{ $pb->no_faktur }}</span>
                                        <span class="block text-slate-500">{{ $pb->tanggal?->format('d/m/Y') }} &middot; {{ $pb->purchaseOrder?->no_po ?? 'Langsung' }}</span>
                                    </td>
                                    <td class="px-4 py-3 font-semibold text-slate-800">{{ $pb->pemasok?->nama }}</td>
                                    <td class="px-4 py-3">
                                        @foreach ($pb->details as $d)
                                            <div>
                                                <span class="font-semibold">{{ $d->barang?->nama ?? $d->kode_barang }}</span>:
                                                Faktur {{ $d->jumlah_faktur }},
                                                <span class="font-bold text-emerald-700">Baik {{ $d->jumlah_baik }}</span>,
                                                <span class="font-bold text-rose-600">Rusak {{ $d->jumlah_rusak }}</span>
                                                @if ($d->catatan)
                                                    <span class="text-slate-500">({{ $d->catatan }})</span>
                                                @endif
                                            </div>
                                        @endforeach
                                    </td>
                                    <td class="px-4 py-3">
                                        <span class="inline-flex rounded-full px-2.5 py-0.5 font-bold
                                            {{ $pb->status_verifikasi === 'disetujui' ? 'bg-emerald-100 text-emerald-800' : ($pb->status_verifikasi === 'ditolak' ? 'bg-rose-100 text-rose-800' : 'bg-amber-100 text-amber-800') }}">
                                            {{ ucfirst($pb->status_verifikasi) }}
                                        </span>
                                        @if ($pb->verifikator)
                                            <span class="block text-[11px] text-slate-500 mt-0.5">Oleh: {{ $pb->verifikator->nama }}</span>
                                        @endif
                                    </td>
                                    <td class="px-4 py-3 text-right whitespace-nowrap">
                                        @if ($isPemilik && $pb->status_verifikasi === 'menunggu')
                                            <form method="POST" action="{{ route('pengadaan.penerimaan.verifikasi', $pb) }}" class="inline">
                                                @csrf
                                                <input type="hidden" name="keputusan" value="setuju">
                                                <button type="submit" class="rounded-lg bg-emerald-700 px-3 py-1.5 font-bold text-white hover:bg-emerald-800">
                                                    Setujui (+Stok Baik)
                                                </button>
                                            </form>
                                            <form method="POST" action="{{ route('pengadaan.penerimaan.verifikasi', $pb) }}" class="inline ml-1">
                                                @csrf
                                                <input type="hidden" name="keputusan" value="tolak">
                                                <button type="submit" class="rounded-lg bg-rose-600 px-3 py-1.5 font-bold text-white hover:bg-rose-700">
                                                    Tolak
                                                </button>
                                            </form>
                                        @elseif (!$isPemilik && $pb->status_verifikasi === 'menunggu')
                                            <span class="text-slate-400 italic">Menunggu Pemilik</span>
                                        @else
                                            <span class="text-slate-400">Selesai</span>
                                        @endif
                                    </td>
                                </tr>
                            @endforeach
                        </tbody>
                    </table>
                </div>
            </div>

            <div class="rounded-2xl border border-slate-200 bg-white shadow-sm overflow-hidden">
                <div class="border-b border-slate-200 px-5 py-3.5">
                    <h2 class="text-base font-bold text-slate-900">Daftar Klaim Retur ke Pemasok (Barang Cacat / Rusak)</h2>
                </div>
                <div class="overflow-x-auto">
                    <table class="min-w-full divide-y divide-slate-200 text-xs">
                        <thead class="bg-slate-50 text-left font-bold text-slate-600">
                            <tr>
                                <th class="px-4 py-3">No. Klaim</th>
                                <th class="px-4 py-3">Faktur &amp; Pemasok</th>
                                <th class="px-4 py-3">Barang Rusak</th>
                                <th class="px-4 py-3">Catatan</th>
                                <th class="px-4 py-3">Status Klaim</th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-slate-100">
                            @forelse ($returPemasokList as $rp)
                                <tr>
                                    <td class="px-4 py-3 font-mono font-bold text-slate-800">{{ $rp->no_retur_pemasok }}</td>
                                    <td class="px-4 py-3">{{ $rp->penerimaan?->no_faktur }} &middot; {{ $rp->pemasok?->nama }}</td>
                                    <td class="px-4 py-3 font-semibold text-rose-700">{{ $rp->barang?->nama }} ({{ $rp->jumlah_rusak }})</td>
                                    <td class="px-4 py-3 text-slate-600">{{ $rp->catatan }}</td>
                                    <td class="px-4 py-3">
                                        <span class="inline-flex rounded-full px-2.5 py-0.5 font-bold {{ $rp->status_klaim === 'selesai_diganti' ? 'bg-emerald-100 text-emerald-800' : 'bg-amber-100 text-amber-800' }}">
                                            {{ $rp->status_klaim }}
                                        </span>
                                    </td>
                                </tr>
                            @empty
                                <tr>
                                    <td colspan="5" class="px-4 py-6 text-center text-slate-500">Belum ada klaim retur pemasok.</td>
                                </tr>
                            @endforelse
                        </tbody>
                    </table>
                </div>
            </div>
        </div>

    {{-- TAB 4: KARTU UTANG DAGANG --}}
    @else
        <div class="rounded-2xl border border-slate-200 bg-white shadow-sm overflow-hidden">
            <div class="flex flex-wrap items-center justify-between gap-2 border-b border-slate-200 px-5 py-3.5">
                <h2 class="text-base font-bold text-slate-900">Kartu Utang Dagang &amp; Pembayaran Pemasok</h2>
                <span class="text-xs font-bold text-rose-700">
                    Total Utang Belum Lunas: Rp {{ number_format($totalUtangBelumLunas, 0, ',', '.') }}
                </span>
            </div>
            <div class="overflow-x-auto">
                <table class="min-w-full divide-y divide-slate-200 text-xs">
                    <thead class="bg-slate-50 text-left font-bold text-slate-600">
                        <tr>
                            <th class="px-4 py-3">No. Faktur</th>
                            <th class="px-4 py-3">Pemasok</th>
                            <th class="px-4 py-3">Metode</th>
                            <th class="px-4 py-3">Jatuh Tempo</th>
                            <th class="px-4 py-3 text-right">Total Tagihan</th>
                            <th class="px-4 py-3">Status</th>
                            <th class="px-4 py-3 text-right">Aksi</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-slate-100">
                        @foreach ($penerimaanList as $pb)
                            <tr>
                                <td class="px-4 py-3 font-mono font-bold text-slate-800">{{ $pb->no_faktur }}</td>
                                <td class="px-4 py-3 font-semibold text-slate-800">{{ $pb->pemasok?->nama }}</td>
                                <td class="px-4 py-3 uppercase font-semibold">{{ $pb->status_bayar }}</td>
                                <td class="px-4 py-3">{{ $pb->jatuh_tempo?->format('d/m/Y') ?? '-' }}</td>
                                <td class="px-4 py-3 text-right font-bold">Rp {{ number_format($pb->total_tagihan, 0, ',', '.') }}</td>
                                <td class="px-4 py-3">
                                    @if ($pb->status_lunas_utang === 'lunas')
                                        <span class="inline-flex rounded-full bg-emerald-100 px-2.5 py-0.5 font-bold text-emerald-800">
                                            Lunas {{ $pb->tanggal_lunas ? '('.$pb->tanggal_lunas->format('d/m/Y').')' : '' }}
                                        </span>
                                    @else
                                        <span class="inline-flex rounded-full bg-rose-100 px-2.5 py-0.5 font-bold text-rose-800">Belum Lunas</span>
                                    @endif
                                </td>
                                <td class="px-4 py-3 text-right">
                                    @if ($isPemilik && $pb->status_lunas_utang === 'belum_lunas')
                                        <form method="POST" action="{{ route('pengadaan.penerimaan.lunasi', $pb) }}">
                                            @csrf
                                            <button type="submit" class="rounded-lg bg-emerald-700 px-3 py-1.5 font-bold text-white hover:bg-emerald-800">
                                                Tandai Lunas
                                            </button>
                                        </form>
                                    @else
                                        <span class="text-slate-400">-</span>
                                    @endif
                                </td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
        </div>
    @endif
</div>
@endsection

@push('scripts')
<script>
const barangOptionsHtml = `@foreach ($barangList as $b)<option value="{{ $b->kode }}" data-harga="{{ $b->harga_beli }}">{{ $b->kode }} - {{ $b->nama }}</option>@endforeach`;
let poIdx = 1;
let terimaIdx = 1;

function isiHargaPo(select) {
    const harga = select.options[select.selectedIndex]?.dataset?.harga || 0;
    const row = select.closest('.po-row');
    const input = row.querySelector('input[name*="harga_beli_satuan"]');
    if (input) input.value = harga;
}

function tambahBarisPo() {
    const wrap = document.getElementById('poRows');
    const div = document.createElement('div');
    div.className = 'grid grid-cols-12 gap-2 po-row';
    div.innerHTML = `
        <select name="items[${poIdx}][kode_barang]" onchange="isiHargaPo(this)" class="col-span-6 rounded-xl border border-slate-300 px-2 py-2">${barangOptionsHtml}</select>
        <input type="number" name="items[${poIdx}][jumlah_pesan]" value="10" min="1" class="col-span-2 rounded-xl border border-slate-300 px-2 py-2">
        <input type="number" name="items[${poIdx}][harga_beli_satuan]" value="0" min="0" step="100" class="col-span-4 rounded-xl border border-slate-300 px-2 py-2">
    `;
    wrap.appendChild(div);
    isiHargaPo(div.querySelector('select'));
    poIdx++;
}

function tambahBarisTerima(kode = null, faktur = 10, baik = 10, rusak = 0) {
    const wrap = document.getElementById('terimaRows');
    const div = document.createElement('div');
    div.className = 'grid grid-cols-12 gap-2 terima-row items-center';
    div.innerHTML = `
        <select name="items[${terimaIdx}][kode_barang]" class="col-span-4 rounded-xl border border-slate-300 px-2 py-2">${barangOptionsHtml}</select>
        <input type="number" name="items[${terimaIdx}][jumlah_faktur]" value="${faktur}" min="1" class="col-span-2 rounded-xl border border-slate-300 px-2 py-2">
        <input type="number" name="items[${terimaIdx}][jumlah_baik]" value="${baik}" min="0" class="col-span-2 rounded-xl border border-slate-300 px-2 py-2">
        <input type="number" name="items[${terimaIdx}][jumlah_rusak]" value="${rusak}" min="0" class="col-span-1 rounded-xl border border-slate-300 px-2 py-2">
        <input type="text" name="items[${terimaIdx}][catatan]" placeholder="Catatan cacat..." class="col-span-3 rounded-xl border border-slate-300 px-2 py-2">
    `;
    wrap.appendChild(div);
    if (kode) div.querySelector('select').value = kode;
    terimaIdx++;
}

function pilihPoTerima() {
    const sel = document.getElementById('poSelect');
    const opt = sel.options[sel.selectedIndex];
    if (!opt || !opt.value) return;
    document.getElementById('pemasokTerima').value = opt.dataset.pemasok;
    const items = JSON.parse(opt.dataset.items || '[]');
    if (items.length > 0) {
        document.getElementById('terimaRows').innerHTML = '';
        terimaIdx = 0;
        items.forEach(d => tambahBarisTerima(d.kode_barang, d.jumlah_pesan, d.jumlah_pesan, 0));
    }
}

function toggleJatuhTempo() {
    const val = document.getElementById('statusBayarSelect').value;
    document.getElementById('jatuhTempoWrap').style.display = val === 'utang' ? 'block' : 'none';
}
</script>
@endpush
