<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Shift extends Model
{
    protected $table = 'shift';

    public $timestamps = false;

    /** @var list<string> */
    protected $fillable = [
        'kode_shift',
        'kasir_id',
        'waktu_buka',
        'waktu_tutup',
        'modal_awal',
        'total_tunai',
        'total_nontunai',
        'total_transaksi',
        'uang_fisik',
        'selisih',
        'terkunci',
        'catatan_klarifikasi',
    ];

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'waktu_buka' => 'datetime',
            'waktu_tutup' => 'datetime',
            'modal_awal' => 'float',
            'total_tunai' => 'float',
            'total_nontunai' => 'float',
            'total_transaksi' => 'integer',
            'uang_fisik' => 'float',
            'selisih' => 'float',
            'terkunci' => 'boolean',
        ];
    }

    public function kasir(): BelongsTo
    {
        return $this->belongsTo(Pengguna::class, 'kasir_id');
    }

    public function transaksi(): HasMany
    {
        return $this->hasMany(Transaksi::class, 'shift_id');
    }

    public function uangSeharusnya(): float
    {
        return $this->modal_awal + $this->total_tunai;
    }

    public function isTerbuka(): bool
    {
        return ! $this->terkunci && $this->waktu_tutup === null;
    }
}
