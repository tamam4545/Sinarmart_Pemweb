@extends('layouts.app')

@section('title', 'Ringkasan Tutup Shift Kasir - Toko Sinar Mart')

@section('content')
<div class="space-y-6">
    <div class="flex flex-col gap-3 sm:flex-row sm:items-center sm:justify-between">
        <div>
            <h1 class="text-2xl font-extrabold text-slate-900">Ringkasan Tutup Shift &amp; Klarifikasi Kasir</h1>
            <p class="text-sm text-slate-500">Perbandingan modal awal + penjualan tunai dengan uang fisik di laci, status kunci, serta catatan klarifikasi.</p>
        </div>
        <div class="flex items-center gap-2 text-xs">
            <form method="GET" action="{{ route('shift.index') }}">
                <select name="periode" onchange="this.form.submit()" class="rounded-xl border border-slate-300 bg-white px-3 py-2 font-semibold text-slate-700">
                    <option value="semua" @selected($periode === 'semua')>Semua Waktu</option>
                    <option value="harian" @selected($periode === 'harian')>Hari Ini</option>
                    <option value="mingguan" @selected($periode === 'mingguan')>7 Hari Terakhir</option>
                    <option value="bulanan" @selected($periode === 'bulanan')>Bulan Ini</option>
                </select>
            </form>
            <a href="{{ route('shift.ekspor') }}" class="rounded-xl bg-sky-700 px-3.5 py-2 font-bold text-white hover:bg-sky-800">
                Ekspor Rekap Shift (.txt)
            </a>
        </div>
    </div>

    <div class="grid grid-cols-2 gap-4 sm:grid-cols-5">
        <div class="rounded-2xl border border-slate-200 bg-white p-4 shadow-sm">
            <span class="text-xs text-slate-500">Jumlah Shift</span>
            <p class="mt-1 text-lg font-extrabold text-slate-900">{{ $ringkasan['total_shift'] }}</p>
        </div>
        <div class="rounded-2xl border border-slate-200 bg-white p-4 shadow-sm">
            <span class="text-xs text-slate-500">Total Modal Awal</span>
            <p class="mt-1 text-lg font-extrabold text-slate-900">Rp {{ number_format($ringkasan['total_modal'], 0, ',', '.') }}</p>
        </div>
        <div class="rounded-2xl border border-slate-200 bg-white p-4 shadow-sm">
            <span class="text-xs text-slate-500">Penjualan Tunai</span>
            <p class="mt-1 text-lg font-extrabold text-emerald-700">Rp {{ number_format($ringkasan['total_tunai'], 0, ',', '.') }}</p>
        </div>
        <div class="rounded-2xl border border-slate-200 bg-white p-4 shadow-sm">
            <span class="text-xs text-slate-500">QRIS / Transfer</span>
            <p class="mt-1 text-lg font-extrabold text-sky-700">Rp {{ number_format($ringkasan['total_nontunai'], 0, ',', '.') }}</p>
        </div>
        <div class="rounded-2xl border border-slate-200 bg-white p-4 shadow-sm">
            <span class="text-xs text-slate-500">Akumulasi Selisih</span>
            <p class="mt-1 text-lg font-extrabold {{ $ringkasan['akumulasi_selisih'] < 0 ? 'text-rose-600' : 'text-emerald-700' }}">
                Rp {{ number_format($ringkasan['akumulasi_selisih'], 0, ',', '.') }}
            </p>
        </div>
    </div>

    <div class="rounded-2xl border border-slate-200 bg-white shadow-sm overflow-hidden">
        <div class="overflow-x-auto">
            <table class="min-w-full divide-y divide-slate-200 text-xs">
                <thead class="bg-slate-50 text-left font-bold text-slate-600">
                    <tr>
                        <th class="px-4 py-3">Shift &amp; Kasir</th>
                        <th class="px-4 py-3 text-right">Modal Awal</th>
                        <th class="px-4 py-3 text-right">Tunai / Non-Tunai</th>
                        <th class="px-4 py-3 text-right">Uang Seharusnya</th>
                        <th class="px-4 py-3 text-right">Uang Fisik</th>
                        <th class="px-4 py-3 text-right">Selisih</th>
                        <th class="px-4 py-3">Kunci &amp; Catatan Klarifikasi</th>
                        <th class="px-4 py-3 text-right">Aksi</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-slate-100">
                    @foreach ($shifts as $s)
                        <tr class="{{ ($s->selisih !== null && abs($s->selisih) > 0) ? 'bg-amber-50/70' : '' }}">
                            <td class="px-4 py-3">
                                <span class="font-mono font-bold text-slate-900">{{ $s->kode_shift ?? ('SHIFT #'.$s->id) }}</span>
                                <span class="block font-semibold text-slate-700">{{ $s->kasir?->nama ?? '-' }}</span>
                                <span class="block text-[11px] text-slate-500">
                                    {{ $s->waktu_buka?->format('d/m/Y H:i') }} &rarr; {{ $s->waktu_tutup?->format('d/m/Y H:i') ?? 'Aktif' }}
                                </span>
                            </td>
                            <td class="px-4 py-3 text-right">Rp {{ number_format($s->modal_awal, 0, ',', '.') }}</td>
                            <td class="px-4 py-3 text-right">
                                <span class="block font-semibold text-emerald-700">Tunai: Rp {{ number_format($s->total_tunai, 0, ',', '.') }}</span>
                                <span class="block text-sky-700">Non: Rp {{ number_format($s->total_nontunai, 0, ',', '.') }} ({{ $s->total_transaksi }} trx)</span>
                            </td>
                            <td class="px-4 py-3 text-right font-bold text-slate-900">Rp {{ number_format($s->uangSeharusnya(), 0, ',', '.') }}</td>
                            <td class="px-4 py-3 text-right">
                                {{ $s->uang_fisik !== null ? 'Rp '.number_format($s->uang_fisik, 0, ',', '.') : '-' }}
                            </td>
                            <td class="px-4 py-3 text-right font-extrabold {{ ($s->selisih ?? 0) < 0 ? 'text-rose-600' : 'text-emerald-700' }}">
                                {{ $s->selisih !== null ? 'Rp '.number_format($s->selisih, 0, ',', '.') : '-' }}
                            </td>
                            <td class="px-4 py-3 max-w-xs">
                                <span class="inline-flex rounded-full px-2 py-0.5 font-bold {{ $s->terkunci ? 'bg-slate-200 text-slate-800' : 'bg-emerald-100 text-emerald-800' }}">
                                    {{ $s->terkunci ? 'Terkunci' : 'Terbuka' }}
                                </span>
                                @if ($s->catatan_klarifikasi)
                                    <p class="mt-1 rounded-lg border border-amber-200 bg-amber-100/70 px-2.5 py-1.5 text-amber-950 font-medium">
                                        {{ $s->catatan_klarifikasi }}
                                    </p>
                                @endif
                            </td>
                            <td class="px-4 py-3 text-right">
                                <button type="button"
                                        onclick="openKlarifikasiModal({{ $s->id }}, '{{ $s->kode_shift ?? $s->id }}', @js($s->catatan_klarifikasi ?? ''))"
                                        class="rounded-lg border border-slate-300 px-2.5 py-1 font-semibold text-slate-700 hover:bg-slate-100">
                                    Catatan
                                </button>
                            </td>
                        </tr>
                    @endforeach
                </tbody>
            </table>
        </div>
    </div>
</div>

{{-- Modal Catatan Klarifikasi --}}
<div id="klarifikasiModal" class="fixed inset-0 z-50 hidden items-center justify-center bg-slate-900/50 p-4">
    <div class="w-full max-w-md rounded-2xl bg-white p-6 shadow-xl">
        <div class="flex items-center justify-between mb-3">
            <h3 class="text-base font-bold text-slate-900">Catatan Klarifikasi Shift (<span id="klShiftCode"></span>)</h3>
            <button type="button" onclick="closeKlarifikasiModal()" class="text-slate-400 hover:text-slate-700 font-bold">&times;</button>
        </div>
        <form id="klarifikasiForm" method="POST" class="space-y-4 text-xs">
            @csrf
            <div>
                <label class="block font-bold text-slate-700 mb-1">Catatan Klarifikasi Pemilik</label>
                <textarea name="catatan_klarifikasi" id="klCatatan" rows="3" required class="w-full rounded-xl border border-slate-300 px-3 py-2"></textarea>
            </div>
            <div class="flex justify-end gap-2">
                <button type="button" onclick="closeKlarifikasiModal()" class="rounded-xl border border-slate-300 px-4 py-2 font-semibold text-slate-700">Batal</button>
                <button type="submit" class="rounded-xl bg-emerald-700 px-4 py-2 font-bold text-white hover:bg-emerald-800">Simpan</button>
            </div>
        </form>
    </div>
</div>
@endsection

@push('scripts')
<script>
function openKlarifikasiModal(id, kode, catatan) {
    document.getElementById('klShiftCode').textContent = kode;
    document.getElementById('klarifikasiForm').action = "{{ url('/shift') }}/" + id + "/klarifikasi";
    document.getElementById('klCatatan').value = catatan || '';
    const m = document.getElementById('klarifikasiModal');
    m.classList.remove('hidden');
    m.classList.add('flex');
}
function closeKlarifikasiModal() {
    const m = document.getElementById('klarifikasiModal');
    m.classList.add('hidden');
    m.classList.remove('flex');
}
</script>
@endpush
