@extends('layouts.app')

@section('title', 'Riwayat Transaksi & Antrean Offline - Toko Sinar Mart')

@section('content')
<div class="space-y-6">
    <div class="flex flex-col gap-3 sm:flex-row sm:items-center sm:justify-between">
        <div>
            <h1 class="text-2xl font-extrabold text-slate-900">Antrean Kirim Offline &amp; Riwayat Transaksi</h1>
            <p class="text-sm text-slate-500">
                Menyelesaikan Bukti 1 &amp; 2: pengiriman ulang transaksi offline memakai <strong>kunci idempoten</strong> agar tidak terjadi pencatatan ganda.
            </p>
        </div>
        <button type="button" onclick="sinkronkanAntrean()"
                class="rounded-xl bg-emerald-700 px-4 py-2.5 text-xs font-bold text-white shadow-sm hover:bg-emerald-800">
            Sinkronkan Antrean Offline Sekarang
        </button>
    </div>

    <div id="syncAlert" class="hidden rounded-xl border px-4 py-3 text-xs font-semibold"></div>

    {{-- Antrean Lokal Browser --}}
    <div class="rounded-2xl border border-amber-200 bg-white shadow-sm overflow-hidden">
        <div class="border-b border-amber-200 bg-amber-50/70 px-5 py-3 flex items-center justify-between">
            <h2 class="text-sm font-bold text-amber-950">Antrean Lokal Browser (Menunggu Sinkronisasi)</h2>
            <button type="button" onclick="hapusTerkirimLokal()" class="text-xs font-semibold text-slate-600 hover:underline">Bersihkan yang Terkirim</button>
        </div>
        <div class="overflow-x-auto">
            <table class="min-w-full divide-y divide-slate-200 text-xs">
                <thead class="bg-slate-50 text-left font-bold text-slate-600">
                    <tr>
                        <th class="px-4 py-2.5">Kunci Idempoten</th>
                        <th class="px-4 py-2.5">Waktu Lokal</th>
                        <th class="px-4 py-2.5">Metode</th>
                        <th class="px-4 py-2.5 text-right">Total</th>
                        <th class="px-4 py-2.5">Status</th>
                    </tr>
                </thead>
                <tbody id="offlineTableBody" class="divide-y divide-slate-100"></tbody>
            </table>
        </div>
    </div>

    {{-- Riwayat Server --}}
    <div class="rounded-2xl border border-slate-200 bg-white shadow-sm overflow-hidden">
        <div class="border-b border-slate-200 px-5 py-3.5">
            <h2 class="text-base font-bold text-slate-900">Riwayat Transaksi Tersimpan di Server</h2>
        </div>
        <div class="overflow-x-auto">
            <table class="min-w-full divide-y divide-slate-200 text-xs">
                <thead class="bg-slate-50 text-left font-bold text-slate-600">
                    <tr>
                        <th class="px-4 py-3">No. Transaksi</th>
                        <th class="px-4 py-3">Waktu</th>
                        <th class="px-4 py-3">Metode</th>
                        <th class="px-4 py-3 text-right">Total</th>
                        <th class="px-4 py-3">Status</th>
                        <th class="px-4 py-3 text-right">Struk</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-slate-100">
                    @forelse ($transaksiList as $trx)
                        <tr>
                            <td class="px-4 py-3 font-mono font-bold text-slate-900">{{ $trx->no_transaksi }}</td>
                            <td class="px-4 py-3">{{ $trx->waktu?->format('d/m/Y H:i') }}</td>
                            <td class="px-4 py-3 uppercase font-semibold">{{ $trx->metode_bayar }}</td>
                            <td class="px-4 py-3 text-right font-bold">Rp {{ number_format($trx->total, 0, ',', '.') }}</td>
                            <td class="px-4 py-3">
                                <span class="inline-flex rounded-full px-2.5 py-0.5 font-bold {{ $trx->status === 'lunas' ? 'bg-emerald-100 text-emerald-800' : 'bg-rose-100 text-rose-800' }}">
                                    {{ strtoupper($trx->status) }}
                                </span>
                            </td>
                            <td class="px-4 py-3 text-right">
                                <a href="{{ route('transaksi.struk', $trx) }}" class="rounded-lg border border-slate-300 px-2.5 py-1 font-semibold text-slate-700 hover:bg-slate-100">
                                    Lihat Struk
                                </a>
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="6" class="px-4 py-6 text-center text-slate-500">Belum ada transaksi di server.</td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </div>
</div>
@endsection

@push('scripts')
<script>
const QUEUE_KEY = 'sinarmart_offline_queue_v1';

function getQueue() {
    try { return JSON.parse(localStorage.getItem(QUEUE_KEY) || '[]'); } catch { return []; }
}

function renderQueue() {
    const q = getQueue();
    const body = document.getElementById('offlineTableBody');
    if (q.length === 0) {
        body.innerHTML = '<tr><td colspan="5" class="px-4 py-5 text-center text-slate-400">Tidak ada antrean transaksi offline di browser ini.</td></tr>';
        return;
    }
    body.innerHTML = q.map(item => `
        <tr>
            <td class="px-4 py-2.5 font-mono text-[11px] text-slate-700">${item.kunci_idempoten}</td>
            <td class="px-4 py-2.5">${item.waktu_lokal || '-'}</td>
            <td class="px-4 py-2.5 uppercase font-semibold">${item.metode_bayar}</td>
            <td class="px-4 py-2.5 text-right font-bold">Rp ${Math.round(item.total || 0).toLocaleString('id-ID')}</td>
            <td class="px-4 py-2.5">
                <span class="rounded-full px-2 py-0.5 font-bold ${item.status_kirim === 'TERKIRIM' ? 'bg-emerald-100 text-emerald-800' : 'bg-amber-100 text-amber-800'}">
                    ${item.status_kirim}
                </span>
            </td>
        </tr>
    `).join('');
}
renderQueue();

function hapusTerkirimLokal() {
    const pending = getQueue().filter(x => x.status_kirim !== 'TERKIRIM');
    localStorage.setItem(QUEUE_KEY, JSON.stringify(pending));
    renderQueue();
}

async function sinkronkanAntrean() {
    const q = getQueue();
    const pending = q.filter(x => x.status_kirim === 'PENDING');
    const alertBox = document.getElementById('syncAlert');

    if (pending.length === 0) {
        alertBox.textContent = 'Tidak ada antrean berstatus PENDING untuk disinkronkan.';
        alertBox.className = 'rounded-xl border border-sky-200 bg-sky-50 px-4 py-3 text-xs font-semibold text-sky-900';
        alertBox.classList.remove('hidden');
        return;
    }

    const res = await fetch(`{{ route('kasir.sync-offline') }}`, {
        method: 'POST',
        headers: {
            'Content-Type': 'application/json',
            'Accept': 'application/json',
            'X-CSRF-TOKEN': document.querySelector('meta[name="csrf-token"]').content,
        },
        body: JSON.stringify({ antrean: pending }),
    });
    const data = await res.json();
    if (!res.ok || !data.ok) {
        alertBox.textContent = data.message || 'Gagal sinkronisasi antrean.';
        alertBox.className = 'rounded-xl border border-rose-200 bg-rose-50 px-4 py-3 text-xs font-semibold text-rose-900';
        alertBox.classList.remove('hidden');
        return;
    }

    const updated = q.map(item => {
        const hit = data.results.find(r => r.kunci_idempoten === item.kunci_idempoten && r.ok);
        return hit ? { ...item, status_kirim: 'TERKIRIM' } : item;
    });
    localStorage.setItem(QUEUE_KEY, JSON.stringify(updated));
    renderQueue();

    alertBox.textContent = data.message;
    alertBox.className = 'rounded-xl border border-emerald-200 bg-emerald-50 px-4 py-3 text-xs font-semibold text-emerald-900';
    alertBox.classList.remove('hidden');
}
</script>
@endpush
