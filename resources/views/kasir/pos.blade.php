@extends('layouts.app')

@section('title', 'Kasir POS - Toko Sinar Mart')

@section('content')
<div class="space-y-5">
    {{-- Header Shift & Simulasi Status Jaringan (Offline-to-Online + Idempotency) --}}
    <div class="flex flex-col gap-3 rounded-2xl border border-slate-200 bg-white p-4 shadow-sm sm:flex-row sm:items-center sm:justify-between">
        <div>
            <h1 class="text-xl font-extrabold text-slate-900">Kasir Point of Sale (POS)</h1>
            <p class="text-xs text-slate-500">
                Shift: <span class="font-mono font-bold text-emerald-700">{{ $shift->kode_shift }}</span> &middot;
                Modal Awal: <span class="font-semibold text-slate-700">Rp {{ number_format($shift->modal_awal, 0, ',', '.') }}</span> &middot;
                Diskon 5% otomatis jika subtotal &gt; Rp 100.000
            </p>
        </div>
        <div class="flex flex-wrap items-center gap-2 text-xs">
            <span id="networkBadge" class="inline-flex items-center gap-1.5 rounded-full bg-emerald-100 px-3 py-1.5 font-bold text-emerald-800">
                <span class="h-2 w-2 rounded-full bg-emerald-600"></span> STATUS: ONLINE
            </span>
            <button type="button" id="toggleNetworkBtn" onclick="toggleNetworkMode()"
                    class="rounded-xl border border-slate-300 bg-white px-3 py-1.5 font-semibold text-slate-700 hover:bg-slate-50">
                Simulasi Putus Jaringan
            </button>
            <a href="{{ route('kasir.riwayat') }}" class="rounded-xl bg-sky-700 px-3 py-1.5 font-bold text-white hover:bg-sky-800">
                Antrean Offline (<span id="offlineCountBadge">0</span>)
            </a>
        </div>
    </div>

    <div class="grid grid-cols-1 gap-6 lg:grid-cols-12">
        {{-- Katalog Barang --}}
        <div class="lg:col-span-6 rounded-2xl border border-slate-200 bg-white p-5 shadow-sm space-y-4">
            <div class="flex items-center justify-between gap-2">
                <h2 class="text-base font-bold text-slate-900">Katalog Barang Aktif</h2>
                <input type="text" id="cariBarangInput" oninput="filterKatalog()" placeholder="Cari kode / nama..."
                       class="w-48 sm:w-56 rounded-xl border border-slate-300 px-3 py-1.5 text-xs focus:border-emerald-600 focus:outline-none">
            </div>

            <div class="overflow-x-auto max-h-[460px] overflow-y-auto">
                <table class="min-w-full divide-y divide-slate-200 text-xs">
                    <thead class="bg-slate-50 text-left font-bold text-slate-600 sticky top-0">
                        <tr>
                            <th class="px-3 py-2">Kode</th>
                            <th class="px-3 py-2">Nama Barang</th>
                            <th class="px-3 py-2 text-right">Harga</th>
                            <th class="px-3 py-2 text-right">Stok</th>
                            <th class="px-3 py-2 text-right">Tambah</th>
                        </tr>
                    </thead>
                    <tbody id="katalogBody" class="divide-y divide-slate-100">
                        @foreach ($barangList as $b)
                            <tr class="katalog-row hover:bg-slate-50"
                                data-search="{{ strtolower($b->kode.' '.$b->nama.' '.$b->kategori) }}">
                                <td class="px-3 py-2.5 font-mono font-bold text-slate-800">{{ $b->kode }}</td>
                                <td class="px-3 py-2.5">
                                    <span class="font-semibold text-slate-900">{{ $b->nama }}</span>
                                    <span class="block text-[11px] text-slate-500">{{ $b->kategori }} &middot; {{ $b->satuan }}</span>
                                </td>
                                <td class="px-3 py-2.5 text-right font-bold text-emerald-800">Rp {{ number_format($b->harga_jual, 0, ',', '.') }}</td>
                                <td class="px-3 py-2.5 text-right">
                                    <span class="font-bold {{ $b->isStokMenipis() ? 'text-rose-600' : 'text-slate-700' }}">{{ $b->stok }}</span>
                                    @if ($b->isStokMenipis())
                                        <span class="block text-[10px] font-bold text-amber-700">MENIPIS!</span>
                                    @endif
                                </td>
                                <td class="px-3 py-2.5 text-right">
                                    <button type="button"
                                            onclick='addToCart(@json($b->kode), @json($b->nama), {{ $b->harga_jual }}, {{ $b->stok }})'
                                            @disabled($b->stok <= 0)
                                            class="rounded-lg bg-emerald-700 px-2.5 py-1 font-bold text-white hover:bg-emerald-800 disabled:bg-slate-300">
                                        + Pilih
                                    </button>
                                </td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
        </div>

        {{-- Keranjang & Pembayaran --}}
        <div class="lg:col-span-6 space-y-4">
            <div class="rounded-2xl border border-slate-200 bg-white p-5 shadow-sm space-y-4">
                <div class="flex items-center justify-between">
                    <h2 class="text-base font-bold text-slate-900">Keranjang Belanja</h2>
                    <button type="button" onclick="resetCart()" class="text-xs font-semibold text-rose-600 hover:underline">Kosongkan</button>
                </div>

                <div class="overflow-x-auto">
                    <table class="min-w-full divide-y divide-slate-200 text-xs">
                        <thead class="bg-slate-50 text-left font-bold text-slate-600">
                            <tr>
                                <th class="px-3 py-2">Barang</th>
                                <th class="px-3 py-2 text-center">Qty</th>
                                <th class="px-3 py-2 text-right">Harga</th>
                                <th class="px-3 py-2 text-right">Subtotal</th>
                                <th class="px-3 py-2"></th>
                            </tr>
                        </thead>
                        <tbody id="cartBody" class="divide-y divide-slate-100">
                            <tr>
                                <td colspan="5" class="px-3 py-6 text-center text-slate-400">Keranjang masih kosong. Pilih barang di sebelah kiri.</td>
                            </tr>
                        </tbody>
                    </table>
                </div>

                <div class="rounded-xl bg-slate-50 p-4 space-y-1.5 text-xs border border-slate-100">
                    <div class="flex justify-between text-slate-600">
                        <span>Subtotal</span>
                        <span id="subtotalText" class="font-bold text-slate-800">Rp 0</span>
                    </div>
                    <div class="flex justify-between text-emerald-700">
                        <span>Diskon Otomatis (&gt; Rp 100.000 = 5%)</span>
                        <span id="diskonText" class="font-bold">Rp 0</span>
                    </div>
                    <div class="flex justify-between border-t border-slate-200 pt-2 text-base font-extrabold text-slate-900">
                        <span>TOTAL BAYAR</span>
                        <span id="totalText" class="text-emerald-700">Rp 0</span>
                    </div>
                </div>

                <div class="grid grid-cols-1 gap-3 sm:grid-cols-2 text-xs">
                    <div>
                        <label class="block font-bold text-slate-700 mb-1">Metode Pembayaran</label>
                        <select id="metodeBayar" onchange="updateMetodeUi()" class="w-full rounded-xl border border-slate-300 px-3 py-2 font-semibold">
                            <option value="tunai">Tunai</option>
                            <option value="qris">QRIS</option>
                            <option value="transfer">Transfer Bank</option>
                        </select>
                    </div>
                    <div id="nominalWrap">
                        <label class="block font-bold text-slate-700 mb-1">Nominal Uang Diterima (Rp)</label>
                        <input type="number" id="nominalBayar" oninput="hitungKembalian()" min="0" step="500" placeholder="0"
                               class="w-full rounded-xl border border-slate-300 px-3 py-2 font-bold text-slate-900">
                    </div>
                    <div id="refWrap" class="hidden">
                        <label class="block font-bold text-slate-700 mb-1">No. Referensi QRIS / Transfer</label>
                        <input type="text" id="referensiBayar" placeholder="REF-123456"
                               class="w-full rounded-xl border border-slate-300 px-3 py-2 font-mono">
                    </div>
                </div>

                <div id="kembalianBar" class="flex items-center justify-between rounded-xl bg-emerald-50 px-4 py-2.5 text-xs font-bold text-emerald-900">
                    <span>Kembalian</span>
                    <span id="kembalianText" class="text-sm">Rp 0</span>
                </div>

                <div id="posAlert" class="hidden rounded-xl border px-3.5 py-2.5 text-xs font-medium"></div>

                <button type="button" onclick="prosesPembayaran()"
                        class="w-full rounded-xl bg-emerald-700 px-4 py-3 text-sm font-bold text-white shadow-sm hover:bg-emerald-800">
                    Konfirmasi Lunas &amp; Cetak Struk
                </button>
            </div>
        </div>
    </div>
</div>

{{-- Modal Struk Setelah Lunas --}}
<div id="strukModal" class="fixed inset-0 z-50 hidden items-center justify-center bg-slate-900/50 p-4">
    <div class="w-full max-w-md rounded-2xl bg-white p-6 shadow-xl space-y-4">
        <div class="flex items-center justify-between">
            <h3 class="text-base font-bold text-emerald-800">Pembayaran Berhasil</h3>
            <button type="button" onclick="tutupModalStruk()" class="text-slate-400 hover:text-slate-700 font-bold">&times;</button>
        </div>
        <pre id="strukPreviewText" class="whitespace-pre font-mono text-xs bg-slate-50 rounded-xl p-4 border border-slate-200 overflow-x-auto"></pre>
        <div class="flex justify-end gap-2 text-xs">
            <a id="strukDownloadLink" href="#" class="rounded-xl bg-sky-700 px-3.5 py-2 font-bold text-white hover:bg-sky-800">Unduh .txt</a>
            <a id="strukFullLink" href="#" class="rounded-xl bg-emerald-700 px-3.5 py-2 font-bold text-white hover:bg-emerald-800">Halaman Cetak</a>
            <button type="button" onclick="tutupModalStruk()" class="rounded-xl border border-slate-300 px-3.5 py-2 font-semibold text-slate-700">Transaksi Baru</button>
        </div>
    </div>
</div>
@endsection

@push('scripts')
<script>
const QUEUE_KEY = 'sinarmart_offline_queue_v1';
let isOnline = true;
let cart = [];
let currentIdempotencyKey = crypto.randomUUID ? crypto.randomUUID() : ('KEY-' + Date.now() + '-' + Math.random().toString(16).slice(2));

function formatRp(num) {
    return 'Rp ' + Math.round(num).toLocaleString('id-ID');
}

function getOfflineQueue() {
    try { return JSON.parse(localStorage.getItem(QUEUE_KEY) || '[]'); } catch { return []; }
}

function updateOfflineBadge() {
    const q = getOfflineQueue();
    document.getElementById('offlineCountBadge').textContent = q.filter(x => x.status_kirim === 'PENDING').length;
}
updateOfflineBadge();

function toggleNetworkMode() {
    isOnline = !isOnline;
    const badge = document.getElementById('networkBadge');
    const btn = document.getElementById('toggleNetworkBtn');
    if (isOnline) {
        badge.className = 'inline-flex items-center gap-1.5 rounded-full bg-emerald-100 px-3 py-1.5 font-bold text-emerald-800';
        badge.innerHTML = '<span class="h-2 w-2 rounded-full bg-emerald-600"></span> STATUS: ONLINE';
        btn.textContent = 'Simulasi Putus Jaringan';
    } else {
        badge.className = 'inline-flex items-center gap-1.5 rounded-full bg-rose-100 px-3 py-1.5 font-bold text-rose-800';
        badge.innerHTML = '<span class="h-2 w-2 rounded-full bg-rose-600"></span> STATUS: OFFLINE (Antrean Lokal)';
        btn.textContent = 'Hubungkan Jaringan';
    }
}

function filterKatalog() {
    const kw = document.getElementById('cariBarangInput').value.toLowerCase().trim();
    document.querySelectorAll('.katalog-row').forEach(row => {
        row.style.display = row.dataset.search.includes(kw) ? '' : 'none';
    });
}

function addToCart(kode, nama, harga, stok) {
    const existing = cart.find(i => i.kode_barang === kode);
    if (existing) {
        if (existing.jumlah + 1 > stok) {
            showPosAlert(`Stok ${nama} tidak mencukupi (tersedia ${stok}).`, false);
            return;
        }
        existing.jumlah++;
    } else {
        if (stok < 1) {
            showPosAlert(`Stok ${nama} habis.`, false);
            return;
        }
        cart.push({ kode_barang: kode, nama, harga, stok, jumlah: 1 });
    }
    hidePosAlert();
    renderCart();
}

function updateQty(idx, delta) {
    const item = cart[idx];
    const next = item.jumlah + delta;
    if (next <= 0) {
        cart.splice(idx, 1);
    } else if (next > item.stok) {
        showPosAlert(`Stok ${item.nama} maksimal ${item.stok}.`, false);
        return;
    } else {
        item.jumlah = next;
    }
    renderCart();
}

function resetCart() {
    cart = [];
    currentIdempotencyKey = crypto.randomUUID ? crypto.randomUUID() : ('KEY-' + Date.now());
    renderCart();
}

function calcTotals() {
    const subtotal = cart.reduce((sum, i) => sum + (i.harga * i.jumlah), 0);
    const diskon = subtotal > 100000 ? Math.round(subtotal * 0.05) : 0;
    const total = subtotal - diskon;
    return { subtotal, diskon, total };
}

function renderCart() {
    const tbody = document.getElementById('cartBody');
    if (cart.length === 0) {
        tbody.innerHTML = '<tr><td colspan="5" class="px-3 py-6 text-center text-slate-400">Keranjang masih kosong.</td></tr>';
    } else {
        tbody.innerHTML = cart.map((item, idx) => `
            <tr>
                <td class="px-3 py-2 font-semibold text-slate-800">${item.kode_barang} - ${item.nama}</td>
                <td class="px-3 py-2 text-center whitespace-nowrap">
                    <button type="button" onclick="updateQty(${idx}, -1)" class="rounded bg-slate-200 px-1.5 py-0.5 font-bold">-</button>
                    <span class="mx-1.5 font-bold">${item.jumlah}</span>
                    <button type="button" onclick="updateQty(${idx}, 1)" class="rounded bg-slate-200 px-1.5 py-0.5 font-bold">+</button>
                </td>
                <td class="px-3 py-2 text-right">${formatRp(item.harga)}</td>
                <td class="px-3 py-2 text-right font-bold">${formatRp(item.harga * item.jumlah)}</td>
                <td class="px-3 py-2 text-right">
                    <button type="button" onclick="updateQty(${idx}, -999)" class="text-rose-600 font-bold">&times;</button>
                </td>
            </tr>
        `).join('');
    }
    const { subtotal, diskon, total } = calcTotals();
    document.getElementById('subtotalText').textContent = formatRp(subtotal);
    document.getElementById('diskonText').textContent = diskon > 0 ? ('-' + formatRp(diskon)) : 'Rp 0';
    document.getElementById('totalText').textContent = formatRp(total);
    hitungKembalian();
}

function updateMetodeUi() {
    const m = document.getElementById('metodeBayar').value;
    const isTunai = m === 'tunai';
    document.getElementById('nominalWrap').classList.toggle('hidden', !isTunai);
    document.getElementById('kembalianBar').classList.toggle('hidden', !isTunai);
    document.getElementById('refWrap').classList.toggle('hidden', isTunai);
    if (!isTunai && !document.getElementById('referensiBayar').value) {
        document.getElementById('referensiBayar').value = 'REF-' + String(Date.now()).slice(-6);
    }
}

function hitungKembalian() {
    const { total } = calcTotals();
    const bayar = parseFloat(document.getElementById('nominalBayar').value || '0');
    const kembali = Math.max(0, bayar - total);
    document.getElementById('kembalianText').textContent = formatRp(kembali);
}

function showPosAlert(msg, ok) {
    const box = document.getElementById('posAlert');
    box.textContent = msg;
    box.className = `rounded-xl border px-3.5 py-2.5 text-xs font-medium ${ok ? 'border-emerald-200 bg-emerald-50 text-emerald-900' : 'border-rose-200 bg-rose-50 text-rose-900'}`;
    box.classList.remove('hidden');
}

function hidePosAlert() {
    document.getElementById('posAlert').classList.add('hidden');
}

async function prosesPembayaran() {
    if (cart.length === 0) {
        showPosAlert('Keranjang belanja masih kosong.', false);
        return;
    }
    const { subtotal, diskon, total } = calcTotals();
    const metode = document.getElementById('metodeBayar').value;
    const nominal = metode === 'tunai' ? parseFloat(document.getElementById('nominalBayar').value || '0') : total;
    const ref = document.getElementById('referensiBayar').value.trim();

    if (metode === 'tunai' && nominal < total) {
        showPosAlert('Nominal pembayaran tunai kurang dari total belanja.', false);
        return;
    }

    const payload = {
        kunci_idempoten: currentIdempotencyKey,
        metode_bayar: metode,
        nominal_bayar: nominal,
        referensi_bayar: ref || null,
        items: cart.map(i => ({ kode_barang: i.kode_barang, jumlah: i.jumlah })),
    };

    if (!isOnline) {
        const q = getOfflineQueue();
        q.unshift({
            ...payload,
            waktu_lokal: new Date().toLocaleString('id-ID'),
            total,
            status_kirim: 'PENDING',
        });
        localStorage.setItem(QUEUE_KEY, JSON.stringify(q));
        updateOfflineBadge();
        showPosAlert('Jaringan OFFLINE: Transaksi disimpan ke Antrean Lokal dengan kunci idempoten. Silakan sinkronkan saat online.', true);
        resetCart();
        document.getElementById('nominalBayar').value = '';
        return;
    }

    try {
        const res = await fetch(`{{ route('kasir.checkout') }}`, {
            method: 'POST',
            headers: {
                'Content-Type': 'application/json',
                'Accept': 'application/json',
                'X-CSRF-TOKEN': document.querySelector('meta[name="csrf-token"]').content,
            },
            body: JSON.stringify(payload),
        });
        const data = await res.json();
        if (!res.ok || !data.ok) {
            showPosAlert(data.message || 'Gagal memproses transaksi.', false);
            return;
        }

        document.getElementById('strukPreviewText').textContent = data.struk_teks;
        document.getElementById('strukDownloadLink').href = data.transaksi.download_url;
        document.getElementById('strukFullLink').href = data.transaksi.struk_url;
        const m = document.getElementById('strukModal');
        m.classList.remove('hidden');
        m.classList.add('flex');

        resetCart();
        document.getElementById('nominalBayar').value = '';
    } catch (err) {
        showPosAlert('Koneksi terputus saat mengirim transaksi.', false);
    }
}

function tutupModalStruk() {
    const m = document.getElementById('strukModal');
    m.classList.add('hidden');
    m.classList.remove('flex');
    window.location.reload();
}
</script>
@endpush
