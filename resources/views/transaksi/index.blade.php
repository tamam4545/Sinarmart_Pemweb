@extends('layouts.app')

@section('title', 'Status Transaksi & Penanda Duplikat - Toko Sinar Mart')

@section('content')
<div class="space-y-6">
    <div class="flex flex-col gap-3 sm:flex-row sm:items-center sm:justify-between">
        <div>
            <h1 class="text-2xl font-extrabold text-slate-900">Status Transaksi &amp; Penanda Diduga Duplikat</h1>
            <p class="text-sm text-slate-500">
                Transaksi lunas tidak boleh diubah nominal/itemnya atau dihapus (Aturan 6). Pemilik dapat menandai transaksi diduga duplikat dengan alasan tercatat.
            </p>
        </div>
        <form method="GET" action="{{ route('transaksi.index') }}" class="flex items-center gap-2 text-xs">
            <select name="status" onchange="this.form.submit()" class="rounded-xl border border-slate-300 bg-white px-3 py-2 font-semibold text-slate-700">
                <option value="semua" @selected($statusFilter === 'semua')>Semua Status</option>
                <option value="lunas" @selected($statusFilter === 'lunas')>Hanya Lunas</option>
                <option value="diduga_duplikat" @selected($statusFilter === 'diduga_duplikat')>Hanya Diduga Duplikat</option>
            </select>
        </form>
    </div>

    @if (!empty($kandidatDuplikat))
        <div class="rounded-2xl border border-amber-300 bg-amber-50 p-4 text-xs text-amber-950 shadow-sm">
            <p class="font-bold">Deteksi Otomatis: {{ count($kandidatDuplikat) }} transaksi terindikasi berpotensi duplikat</p>
            <p class="mt-0.5 text-amber-800">Rincian item &amp; total sama, kasir sama, waktu berdekatan (&le; 5 menit), atau tanpa kunci idempoten.</p>
        </div>
    @endif

    <div class="rounded-2xl border border-slate-200 bg-white shadow-sm overflow-hidden">
        <div class="overflow-x-auto">
            <table class="min-w-full divide-y divide-slate-200 text-xs">
                <thead class="bg-slate-50 text-left font-bold text-slate-600">
                    <tr>
                        <th class="px-4 py-3">No. Transaksi</th>
                        <th class="px-4 py-3">Waktu &amp; Kasir</th>
                        <th class="px-4 py-3">Rincian Item</th>
                        <th class="px-4 py-3 text-right">Total</th>
                        <th class="px-4 py-3">Kunci Idempoten</th>
                        <th class="px-4 py-3">Status</th>
                        <th class="px-4 py-3 text-right">Aksi</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-slate-100">
                    @foreach ($transaksiList as $trx)
                        @php
                            $alasanKandidat = $kandidatDuplikat[$trx->id] ?? null;
                        @endphp
                        <tr class="{{ $alasanKandidat ? 'bg-amber-50/70' : '' }} hover:bg-slate-50">
                            <td class="px-4 py-3 font-mono font-bold text-slate-900">
                                {{ $trx->no_transaksi }}
                                @if ($alasanKandidat)
                                    <span class="mt-1 inline-block rounded bg-amber-200 px-1.5 py-0.5 font-sans text-[10px] font-bold text-amber-950">
                                        Kandidat Duplikat
                                    </span>
                                @endif
                            </td>
                            <td class="px-4 py-3">
                                <span class="block font-semibold text-slate-800">{{ $trx->waktu?->format('d/m/Y H:i') }}</span>
                                <span class="text-slate-500">Kasir: {{ $trx->shift?->kasir?->nama ?? '-' }} &middot; {{ strtoupper($trx->metode_bayar) }}</span>
                            </td>
                            <td class="px-4 py-3 text-slate-600">
                                @foreach ($trx->details as $d)
                                    <div>{{ $d->barang?->nama ?? $d->kode_barang }} &times;{{ $d->jumlah }}</div>
                                @endforeach
                                @if ($alasanKandidat)
                                    <span class="block text-[11px] font-medium text-amber-800 mt-1">{{ $alasanKandidat }}</span>
                                @endif
                            </td>
                            <td class="px-4 py-3 text-right">
                                <span class="block font-bold text-slate-900">Rp {{ number_format($trx->total, 0, ',', '.') }}</span>
                                @if ($trx->diskon > 0)
                                    <span class="text-[11px] text-emerald-700">Diskon -Rp {{ number_format($trx->diskon, 0, ',', '.') }}</span>
                                @endif
                            </td>
                            <td class="px-4 py-3 font-mono text-[11px] text-slate-600">
                                {{ $trx->kunci_idempoten ?? 'NULL (Tanpa Kunci)' }}
                            </td>
                            <td class="px-4 py-3">
                                @if ($trx->status === 'diduga_duplikat')
                                    <span class="inline-flex rounded-full bg-rose-100 px-2.5 py-0.5 font-bold text-rose-800">Diduga Duplikat</span>
                                @else
                                    <span class="inline-flex rounded-full bg-emerald-100 px-2.5 py-0.5 font-bold text-emerald-800">Lunas</span>
                                @endif
                            </td>
                            <td class="px-4 py-3 text-right whitespace-nowrap space-x-1">
                                <a href="{{ route('transaksi.struk', $trx) }}"
                                   class="inline-flex rounded-lg border border-slate-300 px-2.5 py-1 font-semibold text-slate-700 hover:bg-slate-100">
                                    Struk
                                </a>
                                @if ($trx->status === 'lunas')
                                    <button type="button"
                                            onclick="openDuplikatModal({{ $trx->id }}, '{{ $trx->no_transaksi }}', @js($alasanKandidat ?? ''))"
                                            class="rounded-lg bg-rose-600 px-2.5 py-1 font-bold text-white hover:bg-rose-700">
                                        Tandai Duplikat
                                    </button>
                                @endif
                            </td>
                        </tr>
                    @endforeach
                </tbody>
            </table>
        </div>
    </div>
</div>

{{-- Modal Tandai Diduga Duplikat --}}
<div id="duplikatModal" class="fixed inset-0 z-50 hidden items-center justify-center bg-slate-900/50 p-4">
    <div class="w-full max-w-md rounded-2xl bg-white p-6 shadow-xl">
        <div class="flex items-center justify-between mb-3">
            <h3 class="text-base font-bold text-slate-900">Tandai Diduga Duplikat (<span id="dupNoTrx"></span>)</h3>
            <button type="button" onclick="closeDuplikatModal()" class="text-slate-400 hover:text-slate-700 font-bold">&times;</button>
        </div>
        <p class="text-xs text-slate-500 mb-4">
            Data transaksi asli tidak dihapus. Penandaan akan mengecualikan transaksi ini dari omzet laporan dan tercatat di Jejak Perubahan.
        </p>
        <form id="duplikatForm" method="POST" class="space-y-4 text-xs">
            @csrf
            <div>
                <label class="block font-bold text-slate-700 mb-1">Alasan Penandaan (Wajib)</label>
                <textarea name="alasan" id="dupAlasan" rows="3" required
                          placeholder="Contoh: Kiriman ulang saat jaringan pulih, rincian identik dengan transaksi 1 menit sebelumnya"
                          class="w-full rounded-xl border border-slate-300 px-3 py-2 focus:border-rose-500 focus:outline-none"></textarea>
            </div>
            <div class="flex justify-end gap-2">
                <button type="button" onclick="closeDuplikatModal()" class="rounded-xl border border-slate-300 px-4 py-2 font-semibold text-slate-700">Batal</button>
                <button type="submit" class="rounded-xl bg-rose-600 px-4 py-2 font-bold text-white hover:bg-rose-700">Simpan Penanda</button>
            </div>
        </form>
    </div>
</div>
@endsection

@push('scripts')
<script>
function openDuplikatModal(id, noTrx, saranAlasan) {
    document.getElementById('dupNoTrx').textContent = noTrx;
    document.getElementById('duplikatForm').action = "{{ url('/transaksi') }}/" + id + "/duplikat";
    document.getElementById('dupAlasan').value = saranAlasan || '';
    const m = document.getElementById('duplikatModal');
    m.classList.remove('hidden');
    m.classList.add('flex');
}
function closeDuplikatModal() {
    const m = document.getElementById('duplikatModal');
    m.classList.add('hidden');
    m.classList.remove('flex');
}
</script>
@endpush
