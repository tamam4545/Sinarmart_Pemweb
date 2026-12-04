@extends('layouts.app')

@section('title', 'Buka Shift Kasir - Toko Sinar Mart')

@section('content')
<div class="mx-auto max-w-md py-6">
    <div class="rounded-2xl border border-slate-200 bg-white p-6 sm:p-8 shadow-sm space-y-5">
        <div>
            <span class="inline-flex rounded-full bg-emerald-100 px-2.5 py-0.5 text-[11px] font-bold text-emerald-800">
                Aturan Bisnis 9 &middot; Shift Tunggal
            </span>
            <h1 class="mt-2 text-2xl font-extrabold text-slate-900">Buka Shift Kasir</h1>
            <p class="mt-1 text-xs text-slate-500">
                Masukkan modal awal uang di laci kas sebelum memulai transaksi penjualan. Satu kasir hanya boleh memiliki satu shift terbuka pada satu waktu.
            </p>
        </div>

        <form method="POST" action="{{ route('kasir.buka-shift.store') }}" class="space-y-4 text-xs">
            @csrf
            <div>
                <label class="block font-bold text-slate-700 mb-1">Kasir Bertugas</label>
                <input type="text" value="{{ auth()->user()->nama }}" disabled
                       class="w-full rounded-xl border border-slate-200 bg-slate-50 px-3.5 py-2.5 font-semibold text-slate-700">
            </div>
            <div>
                <label for="modal_awal" class="block font-bold text-slate-700 mb-1">Modal Awal Laci Kas (Rp)</label>
                <input id="modal_awal" name="modal_awal" type="number" min="0" step="1000" value="{{ old('modal_awal', 200000) }}" required
                       class="w-full rounded-xl border border-slate-300 px-3.5 py-3 text-base font-extrabold text-slate-900 focus:border-emerald-600 focus:outline-none">
            </div>
            <button type="submit"
                    class="w-full rounded-xl bg-emerald-700 px-4 py-3 text-sm font-bold text-white shadow-sm hover:bg-emerald-800">
                Buka Shift &amp; Masuk Kasir POS
            </button>
        </form>
    </div>
</div>
@endsection
