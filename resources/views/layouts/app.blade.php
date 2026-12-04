<!DOCTYPE html>
<html lang="id" class="h-full bg-slate-50">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <title>@yield('title', 'Toko Sinar Mart')</title>
    @vite(['resources/css/app.css', 'resources/js/app.js'])
</head>
<body class="min-h-full text-slate-800 antialiased">
@php
    $user = auth()->user();
    $role = $user?->peran;
@endphp

<div class="min-h-screen flex flex-col">
    {{-- Top Navigation Bar dengan Logo Sinar Mart di Kiri Atas Setiap Halaman --}}
    <header class="sticky top-0 z-30 border-b border-slate-200 bg-white/95 backdrop-blur">
        <div class="mx-auto flex max-w-7xl items-center justify-between gap-4 px-4 py-3 sm:px-6 lg:px-8">
            <div class="flex items-center gap-3">
                <x-brand-logo :subtitle="'Sistem POS, Inventaris & Pelaporan'" />
            </div>

            <div class="flex items-center gap-3">
                @if ($user)
                    <div class="hidden sm:flex flex-col items-end text-right">
                        <span class="text-sm font-semibold text-slate-800">{{ $user->nama }}</span>
                        <span class="inline-flex items-center rounded-full bg-emerald-100 px-2 py-0.5 text-[11px] font-semibold text-emerald-800">
                            {{ $user->roleLabel() }}
                        </span>
                    </div>
                    <form method="POST" action="{{ route('logout') }}">
                        @csrf
                        <button type="submit" class="inline-flex items-center gap-1.5 rounded-lg bg-rose-600 px-3 py-2 text-xs font-semibold text-white shadow-sm hover:bg-rose-700 focus:outline-none focus:ring-2 focus:ring-rose-500">
                            Keluar
                        </button>
                    </form>
                @endif
            </div>
        </div>

        @if ($user)
            <nav class="border-t border-slate-100 bg-slate-50/80">
                <div class="mx-auto flex max-w-7xl items-center gap-1.5 overflow-x-auto px-4 py-2 sm:px-6 lg:px-8 text-xs font-semibold">
                    @if ($role === 'pemilik')
                        <a href="{{ route('pemilik.dashboard') }}"
                           class="shrink-0 rounded-lg px-3 py-1.5 {{ request()->routeIs('pemilik.dashboard') ? 'bg-emerald-700 text-white' : 'text-slate-700 hover:bg-emerald-50 hover:text-emerald-800' }}">
                            Dashboard Pemilik
                        </a>
                    @endif

                    @if (in_array($role, ['admin_gudang', 'pemilik'], true))
                        <a href="{{ route('barang.index') }}"
                           class="shrink-0 rounded-lg px-3 py-1.5 {{ request()->routeIs('barang.*') ? 'bg-emerald-700 text-white' : 'text-slate-700 hover:bg-emerald-50 hover:text-emerald-800' }}">
                            Barang &amp; Stok
                        </a>
                        <a href="{{ route('pengadaan.index') }}"
                           class="shrink-0 rounded-lg px-3 py-1.5 {{ request()->routeIs('pengadaan.*') ? 'bg-emerald-700 text-white' : 'text-slate-700 hover:bg-emerald-50 hover:text-emerald-800' }}">
                            PO, Penerimaan &amp; Utang
                        </a>
                    @endif

                    @if (in_array($role, ['kasir', 'pemilik'], true))
                        <a href="{{ route('kasir.index') }}"
                           class="shrink-0 rounded-lg px-3 py-1.5 {{ request()->routeIs('kasir.pos', 'kasir.buka-shift') ? 'bg-emerald-700 text-white' : 'text-slate-700 hover:bg-emerald-50 hover:text-emerald-800' }}">
                            Kasir POS
                        </a>
                        <a href="{{ route('kasir.riwayat') }}"
                           class="shrink-0 rounded-lg px-3 py-1.5 {{ request()->routeIs('kasir.riwayat') ? 'bg-emerald-700 text-white' : 'text-slate-700 hover:bg-emerald-50 hover:text-emerald-800' }}">
                            Antrean Offline &amp; Riwayat
                        </a>
                        <a href="{{ route('kasir.tutup-shift') }}"
                           class="shrink-0 rounded-lg px-3 py-1.5 {{ request()->routeIs('kasir.tutup-shift') ? 'bg-emerald-700 text-white' : 'text-slate-700 hover:bg-emerald-50 hover:text-emerald-800' }}">
                            Tutup Shift
                        </a>
                        <a href="{{ route('retur.index') }}"
                           class="shrink-0 rounded-lg px-3 py-1.5 {{ request()->routeIs('retur.*') ? 'bg-emerald-700 text-white' : 'text-slate-700 hover:bg-emerald-50 hover:text-emerald-800' }}">
                            Retur Pelanggan
                        </a>
                    @endif

                    @if ($role === 'pemilik')
                        <a href="{{ route('transaksi.index') }}"
                           class="shrink-0 rounded-lg px-3 py-1.5 {{ request()->routeIs('transaksi.*') ? 'bg-emerald-700 text-white' : 'text-slate-700 hover:bg-emerald-50 hover:text-emerald-800' }}">
                            Status Transaksi &amp; Duplikat
                        </a>
                        <a href="{{ route('shift.index') }}"
                           class="shrink-0 rounded-lg px-3 py-1.5 {{ request()->routeIs('shift.*') ? 'bg-emerald-700 text-white' : 'text-slate-700 hover:bg-emerald-50 hover:text-emerald-800' }}">
                            Ringkasan Shift
                        </a>
                        <a href="{{ route('pemilik.jejak') }}"
                           class="shrink-0 rounded-lg px-3 py-1.5 {{ request()->routeIs('pemilik.jejak') ? 'bg-emerald-700 text-white' : 'text-slate-700 hover:bg-emerald-50 hover:text-emerald-800' }}">
                            Jejak Perubahan
                        </a>
                    @endif

                    @if (in_array($role, ['pemasok', 'pemilik'], true))
                        <a href="{{ route('pemasok.portal') }}"
                           class="shrink-0 rounded-lg px-3 py-1.5 {{ request()->routeIs('pemasok.*') ? 'bg-emerald-700 text-white' : 'text-slate-700 hover:bg-emerald-50 hover:text-emerald-800' }}">
                            Portal Pemasok
                        </a>
                    @endif
                </div>
            </nav>
        @endif
    </header>

    <main class="flex-1 mx-auto w-full max-w-7xl px-4 py-6 sm:px-6 lg:px-8">
        @if (session('success'))
            <div class="mb-5 rounded-xl border border-emerald-200 bg-emerald-50 px-4 py-3 text-sm font-medium text-emerald-900 shadow-sm">
                {{ session('success') }}
            </div>
        @endif

        @if (session('info'))
            <div class="mb-5 rounded-xl border border-sky-200 bg-sky-50 px-4 py-3 text-sm font-medium text-sky-900 shadow-sm">
                {{ session('info') }}
            </div>
        @endif

        @if ($errors->any())
            <div class="mb-5 rounded-xl border border-rose-200 bg-rose-50 px-4 py-3 text-sm text-rose-900 shadow-sm">
                <p class="font-semibold mb-1">Terjadi kesalahan validasi:</p>
                <ul class="list-disc list-inside space-y-0.5">
                    @foreach ($errors->all() as $error)
                        <li>{{ $error }}</li>
                    @endforeach
                </ul>
            </div>
        @endif

        @yield('content')
    </main>

    <footer class="border-t border-slate-200 bg-white py-4 text-center text-xs text-slate-500">
        Toko Sinar Mart &middot; Jam Operasional 07.00 &ndash; 21.00 WIB &middot; Sistem Inventaris, Kasir POS &amp; Pelaporan Terintegrasi
    </footer>
</div>

@stack('scripts')
</body>
</html>
