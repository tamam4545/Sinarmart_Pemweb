<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class ReturPemasok extends Model
{
    protected $table = 'retur_pemasok';

    public $timestamps = false;

    /** @var list<string> */
    protected $fillable = [
        'no_retur_pemasok',
        'penerimaan_id',
        'pemasok_id',
        'kode_barang',
        'jumlah_rusak',
        'catatan',
        'status_klaim',
        'tanggal',
        'diverifikasi_oleh',
    ];

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'jumlah_rusak' => 'integer',
            'tanggal' => 'datetime',
        ];
    }

    public function penerimaan(): BelongsTo
    {
        return $this->belongsTo(Penerimaan::class, 'penerimaan_id');
    }

    public function pemasok(): BelongsTo
    {
        return $this->belongsTo(Pemasok::class, 'pemasok_id');
    }

    public function barang(): BelongsTo
    {
        return $this->belongsTo(Barang::class, 'kode_barang', 'kode');
    }

    public function verifikator(): BelongsTo
    {
        return $this->belongsTo(Pengguna::class, 'diverifikasi_oleh');
    }
}
