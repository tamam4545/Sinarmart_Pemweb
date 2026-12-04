<?php

namespace App\Services;

use App\Models\JejakPerubahan;
use App\Models\Pengguna;

class AuditService
{
    public function catat(
        ?Pengguna $pengguna,
        string $tabel,
        string $aksi,
        ?string $nilaiLama,
        ?string $nilaiBaru,
        ?string $alasan = null
    ): JejakPerubahan {
        return JejakPerubahan::create([
            'waktu' => now(),
            'pengguna_id' => $pengguna?->id,
            'tabel' => $tabel,
            'aksi' => $aksi,
            'nilai_lama' => $nilaiLama,
            'nilai_baru' => $nilaiBaru,
            'alasan' => $alasan,
        ]);
    }
}
