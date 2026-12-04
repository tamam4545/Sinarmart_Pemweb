@extends('layouts.app')

@section('title', 'Tutup Shift Kasir - Toko Sinar Mart')

@section('content')
@php
    $uangSeharusnya = $shift->uangSeharusnya();
@endphp

<div class="mx-auto max-w-lg py-4">
    <div class="rounded-2xl border border-slate-200 bg-white p-6 sm:p-8 shadow-sm space-y-5">
        <div>
            <span class="inline-flex rounded-full bg-amber-100 px-2.5 py-0.5 text-[11px] font-bold text-amber-800">
                Rekapitulasi &amp; Penguncian Shift
            </span>
            <h1 class="mt-2 text-2xl font-extrabold text-slate-900">Tutup Shift Kasir ({{ $shift->kode_shift }})</h1>
            <p class="mt-1 text-xs text-slate-500">Hitung uang fisik di laci kasir. Setelah dikunci, rekap shift tidak dapat diubah lagi.</p>
        </div>

        <div class="rounded-xl border border-slate-200 bg-slate-50 p-4 space-y-2 text-xs">
            <div class="flex justify-between">
                <span class="text-slate-600">Modal Awal Kas</span>
                <span class="font-bold text-slate-900">Rp {{ number_format($shift->modal_awal, 0, ',', '.') }}</span>
            </div>
            <div class="flex justify-between">
                <span class="text-slate-600">Penjualan Tunai</span>
                <span class="font-bold text-emerald-700">Rp {{ number_format($shift->total_tunai, 0, ',', '.') }}</span>
            </div>
            <div class="flex justify-between">
                <span class="text-slate-600">Penjualan QRIS / Transfer</span>
                <span class="font-bold text-sky-700">Rp {{ number_format($shift->total_nontunai, 0, ',', '.') }}</span>
            </div>
            <div class="flex justify-between">
                <span class="text-slate-600">Jumlah Transaksi Lunas</span>
                <span class="font-bold text-slate-900">{{ $shift->total_transaksi }} transaksi</span>
            </div>
            <div class="flex justify-between border-t border-slate-200 pt-2 text-sm font-extrabold text-emerald-800">
                <span>Uang Fisik Seharusnya (Modal + Tunai)</span>
                <span>Rp {{ number_format($uangSeharusnya, 0, ',', '.') }}</span>
            </div>
        </div>

        <form method="POST" action="{{ route('kasir.tutup-shift.store') }}" class="space-y-4 text-xs">
            @csrf
            <div>
                <label for="uang_fisik" class="block font-bold text-slate-700 mb-1">Uang Fisik Hasil Hitung di Laci (Rp)</label>
                <input id="uang_fisik" name="uang_fisik" type="number" min="0" step="500" required
                       value="{{ old('uang_fisik', $uangSeharusnya) }}"
                       oninput="hitungSelisihShift()"
                       class="w-full rounded-xl border border-slate-300 px-3.5 py-2.5 text-base font-extrabold text-slate-900 focus:border-emerald-600 focus:outline-none">
            </div>

            <div class="flex items-center justify-between rounded-xl bg-slate-100 px-4 py-2.5 font-bold">
                <span class="text-slate-700">Selisih Kas Laci</span>
                <span id="selisihShiftVal" class="text-sm text-emerald-700">Rp 0</span>
            </div>

            <div>
                <label for="catatan_klarifikasi" class="block font-bold text-slate-700 mb-1">Catatan Klarifikasi Laci (Jika ada selisih)</label>
                <textarea id="catatan_klarifikasi" name="catatan_klarifikasi" rows="2"
                          placeholder="Contoh: Semua uang kas sesuai, atau alasan selisih..."
                          class="w-full rounded-xl border border-slate-300 px-3.5 py-2">{{ old('catatan_klarifikasi') }}</textarea>
            </div>

            <div class="flex gap-2">
                <a href="{{ route('kasir.pos') }}" class="flex-1 rounded-xl border border-slate-300 px-4 py-3 text-center font-bold text-slate-700 hover:bg-slate-50">
                    Kembali ke POS
                </a>
                <button type="submit" class="flex-1 rounded-xl bg-emerald-700 px-4 py-3 font-bold text-white shadow-sm hover:bg-emerald-800">
                    Tutup &amp; Kunci Shift
                </button>
            </div>
        </form>
    </div>
</div>
@endsection

@push('scripts')
<script>
const uangSeharusnya = {{ $uangSeharusnya }};
function hitungSelisihShift() {
    const fisik = parseFloat(document.getElementById('uang_fisik').value || '0');
    const selisih = fisik - uangSeharusnya;
    const el = document.getElementById('selisihShiftVal');
    el.textContent = (selisih < 0 ? '-Rp ' : 'Rp ') + Math.abs(Math.round(selisih)).toLocaleString('id-ID');
    el.className = 'text-sm font-extrabold ' + (selisih < 0 ? 'text-rose-600' : 'text-emerald-700');
}
hitungSelisihShift();
</script>
@endpush
