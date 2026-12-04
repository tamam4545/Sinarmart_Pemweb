@extends('layouts.app')

@section('title', 'Struk '.$transaksi->no_transaksi.' - Toko Sinar Mart')

@section('content')
<div class="mx-auto max-w-md space-y-4">
    <div class="flex items-center justify-between print:hidden">
        <h1 class="text-lg font-extrabold text-slate-900">Struk Penjualan</h1>
        <div class="flex gap-2 text-xs">
            <button type="button" onclick="window.print()"
                    class="rounded-xl bg-emerald-700 px-3.5 py-2 font-bold text-white hover:bg-emerald-800">
                Cetak Struk
            </button>
            <a href="{{ route('transaksi.struk.download', $transaksi) }}"
               class="rounded-xl bg-sky-700 px-3.5 py-2 font-bold text-white hover:bg-sky-800">
                Unduh .txt
            </a>
            <a href="{{ url()->previous() }}"
               class="rounded-xl border border-slate-300 bg-white px-3.5 py-2 font-semibold text-slate-700 hover:bg-slate-50">
                Kembali
            </a>
        </div>
    </div>

    <div class="rounded-2xl border border-slate-200 bg-white p-6 shadow-sm">
        <div class="mb-4 flex items-center justify-between border-b border-dashed border-slate-300 pb-3">
            <x-brand-logo :compact="true" :subtitle="'Struk Resmi'" />
            <span class="rounded-full px-2.5 py-0.5 text-[11px] font-bold {{ $transaksi->status === 'lunas' ? 'bg-emerald-100 text-emerald-800' : 'bg-rose-100 text-rose-800' }}">
                {{ strtoupper($transaksi->status) }}
            </span>
        </div>

        <pre class="whitespace-pre font-mono text-xs leading-relaxed text-slate-900 bg-slate-50 rounded-xl p-4 overflow-x-auto border border-slate-100">{{ $teksStruk }}</pre>
    </div>
</div>
@endsection
