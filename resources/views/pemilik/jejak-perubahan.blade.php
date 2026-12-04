@extends('layouts.app')

@section('title', 'Jejak Perubahan (Audit Log) - Toko Sinar Mart')

@section('content')
<div class="space-y-5">
    <div class="flex flex-col gap-3 sm:flex-row sm:items-center sm:justify-between">
        <div>
            <h1 class="text-2xl font-extrabold text-slate-900">Jejak Perubahan (Audit Trail)</h1>
            <p class="text-sm text-slate-500">Rekam perubahan harga, verifikasi stok penerimaan, penandaan duplikat, retur, dan tutup shift.</p>
        </div>
        <form method="GET" action="{{ route('pemilik.jejak') }}" class="flex items-center gap-2">
            <select name="tabel" onchange="this.form.submit()"
                    class="rounded-xl border border-slate-300 bg-white px-3 py-2 text-xs font-semibold text-slate-700">
                <option value="">Semua Tabel</option>
                @foreach ($tabelList as $t)
                    <option value="{{ $t }}" @selected($selectedTabel === $t)>{{ $t }}</option>
                @endforeach
            </select>
        </form>
    </div>

    <div class="rounded-2xl border border-slate-200 bg-white shadow-sm overflow-hidden">
        <div class="overflow-x-auto">
            <table class="min-w-full divide-y divide-slate-200 text-xs">
                <thead class="bg-slate-50 text-left font-bold text-slate-600">
                    <tr>
                        <th class="px-4 py-3">Waktu</th>
                        <th class="px-4 py-3">Pengguna</th>
                        <th class="px-4 py-3">Tabel</th>
                        <th class="px-4 py-3">Aksi</th>
                        <th class="px-4 py-3">Nilai Lama</th>
                        <th class="px-4 py-3">Nilai Baru</th>
                        <th class="px-4 py-3">Alasan / Keterangan</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-slate-100">
                    @forelse ($logs as $log)
                        <tr class="hover:bg-slate-50">
                            <td class="px-4 py-3 whitespace-nowrap text-slate-600">{{ $log->waktu?->format('d/m/Y H:i:s') }}</td>
                            <td class="px-4 py-3 font-semibold text-slate-800">{{ $log->pengguna?->nama ?? 'Sistem' }}</td>
                            <td class="px-4 py-3"><span class="rounded-md bg-slate-100 px-2 py-0.5 font-mono text-slate-700">{{ $log->tabel }}</span></td>
                            <td class="px-4 py-3 font-bold text-emerald-800">{{ $log->aksi }}</td>
                            <td class="px-4 py-3 font-mono text-slate-600">{{ $log->nilai_lama ?? '-' }}</td>
                            <td class="px-4 py-3 font-mono text-slate-800">{{ $log->nilai_baru ?? '-' }}</td>
                            <td class="px-4 py-3 text-slate-700">{{ $log->alasan ?? '-' }}</td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="7" class="px-4 py-8 text-center text-slate-500">Belum ada catatan perubahan.</td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>
        @if ($logs->hasPages())
            <div class="border-t border-slate-200 px-4 py-3">
                {{ $logs->links() }}
            </div>
        @endif
    </div>
</div>
@endsection
