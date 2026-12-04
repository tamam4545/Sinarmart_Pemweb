<!DOCTYPE html>
<html lang="id" class="h-full bg-slate-50">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Masuk Sistem - Toko Sinar Mart</title>
    @vite(['resources/css/app.css', 'resources/js/app.js'])
</head>
<body class="min-h-full flex flex-col justify-between bg-gradient-to-br from-emerald-50 via-white to-slate-100 text-slate-800 antialiased">

<header class="w-full border-b border-slate-200/80 bg-white/90 backdrop-blur">
    <div class="mx-auto flex max-w-7xl items-center justify-between px-4 py-3 sm:px-6 lg:px-8">
        <x-brand-logo :subtitle="'Aplikasi POS, Gudang, Pemasok & Pemilik'" />
        <span class="hidden sm:inline-flex items-center rounded-full bg-emerald-100 px-3 py-1 text-xs font-semibold text-emerald-800">
            07.00 &ndash; 21.00 WIB
        </span>
    </div>
</header>

<main class="mx-auto flex w-full max-w-5xl flex-1 items-center justify-center px-4 py-10">
    <div class="grid w-full gap-8 lg:grid-cols-12 items-center">
        <div class="lg:col-span-6 space-y-4">
            <span class="inline-flex items-center rounded-full bg-emerald-700/10 px-3 py-1 text-xs font-bold uppercase tracking-wider text-emerald-800">
                Toko Sinar Mart
            </span>
            <h1 class="text-3xl font-extrabold tracking-tight text-slate-900 sm:text-4xl">
                Sistem Manajemen Inventaris, Kasir POS &amp; Pelaporan Terpadu
            </h1>
            <p class="text-sm leading-relaxed text-slate-600">
                Mengelola stok barang, Purchase Order ke 12 pemasok tetap, verifikasi barang masuk baik/rusak,
                transaksi kasir dengan pencegahan duplikasi (idempotency), retur pelanggan, serta laporan laba kotor &amp; selisih shift secara akurat.
            </p>

            <div class="rounded-2xl border border-slate-200 bg-white p-4 shadow-sm">
                <p class="text-xs font-bold uppercase tracking-wide text-slate-500 mb-2.5">
                    Akun Uji Cepat (Klik untuk Mengisi)
                </p>
                <div class="grid grid-cols-1 sm:grid-cols-2 gap-2 text-xs">
                    <button type="button" onclick="fillLogin('pemilik', 'pemilik123')"
                            class="rounded-xl border border-emerald-200 bg-emerald-50/70 px-3 py-2 text-left hover:bg-emerald-100 transition">
                        <span class="block font-bold text-emerald-900">Pemilik</span>
                        <span class="text-emerald-700">pemilik / pemilik123</span>
                    </button>
                    <button type="button" onclick="fillLogin('admin_gudang', 'admin123')"
                            class="rounded-xl border border-sky-200 bg-sky-50/70 px-3 py-2 text-left hover:bg-sky-100 transition">
                        <span class="block font-bold text-sky-900">Admin Gudang</span>
                        <span class="text-sky-700">admin_gudang / admin123</span>
                    </button>
                    <button type="button" onclick="fillLogin('rina', 'kasir123')"
                            class="rounded-xl border border-amber-200 bg-amber-50/70 px-3 py-2 text-left hover:bg-amber-100 transition">
                        <span class="block font-bold text-amber-900">Kasir (Rina)</span>
                        <span class="text-amber-700">rina / kasir123</span>
                    </button>
                    <button type="button" onclick="fillLogin('pemasok', 'pemasok123')"
                            class="rounded-xl border border-purple-200 bg-purple-50/70 px-3 py-2 text-left hover:bg-purple-100 transition">
                        <span class="block font-bold text-purple-900">Pemasok (CV Tirta)</span>
                        <span class="text-purple-700">pemasok / pemasok123</span>
                    </button>
                </div>
            </div>
        </div>

        <div class="lg:col-span-6">
            <div class="rounded-2xl border border-slate-200 bg-white p-6 sm:p-8 shadow-lg">
                <h2 class="text-xl font-bold text-slate-900 mb-1">Masuk ke Sistem</h2>
                <p class="text-xs text-slate-500 mb-6">Gunakan akun sesuai peran Anda (Pemilik, Admin Gudang, Kasir, atau Pemasok).</p>

                @if (session('success'))
                    <div class="mb-4 rounded-xl border border-emerald-200 bg-emerald-50 px-4 py-2.5 text-xs font-medium text-emerald-900">
                        {{ session('success') }}
                    </div>
                @endif

                @if ($errors->any())
                    <div class="mb-4 rounded-xl border border-rose-200 bg-rose-50 px-4 py-2.5 text-xs text-rose-800">
                        {{ $errors->first() }}
                    </div>
                @endif

                <form method="POST" action="{{ route('login.submit') }}" class="space-y-4">
                    @csrf
                    <div>
                        <label for="username" class="block text-xs font-bold text-slate-700 mb-1.5">Username</label>
                        <input id="username" name="username" type="text" value="{{ old('username') }}" required autofocus
                               placeholder="Contoh: pemilik, admin_gudang, rina, pemasok"
                               class="w-full rounded-xl border border-slate-300 px-3.5 py-2.5 text-sm focus:border-emerald-600 focus:outline-none focus:ring-2 focus:ring-emerald-600/20">
                    </div>
                    <div>
                        <label for="password" class="block text-xs font-bold text-slate-700 mb-1.5">Password</label>
                        <input id="password" name="password" type="password" required
                               placeholder="Masukkan password"
                               class="w-full rounded-xl border border-slate-300 px-3.5 py-2.5 text-sm focus:border-emerald-600 focus:outline-none focus:ring-2 focus:ring-emerald-600/20">
                    </div>
                    <div class="flex items-center justify-between">
                        <label class="inline-flex items-center gap-2 text-xs text-slate-600">
                            <input type="checkbox" name="remember" class="rounded border-slate-300 text-emerald-700 focus:ring-emerald-600">
                            Ingat sesi saya
                        </label>
                    </div>
                    <button type="submit"
                            class="w-full rounded-xl bg-emerald-700 px-4 py-3 text-sm font-bold text-white shadow-sm hover:bg-emerald-800 focus:outline-none focus:ring-2 focus:ring-emerald-600">
                        Masuk ke Sistem
                    </button>
                </form>
            </div>
        </div>
    </div>
</main>

<footer class="border-t border-slate-200 bg-white/80 py-3 text-center text-xs text-slate-500">
    Toko Sinar Mart &middot; Autentikasi Berbasis Peran &amp; Password Ter-Hash
</footer>

<script>
function fillLogin(u, p) {
    document.getElementById('username').value = u;
    document.getElementById('password').value = p;
}
</script>
</body>
</html>
