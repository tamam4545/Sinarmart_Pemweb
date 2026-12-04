<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class PurchaseOrder extends Model
{
    protected $table = 'purchase_order';

    public $timestamps = false;

    /** @var list<string> */
    protected $fillable = [
        'no_po',
        'pemasok_id',
        'tanggal',
        'status',
        'catatan',
        'total_estimasi',
        'dibuat_oleh',
    ];

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'tanggal' => 'date',
            'total_estimasi' => 'float',
        ];
    }

    public function pemasok(): BelongsTo
    {
        return $this->belongsTo(Pemasok::class, 'pemasok_id');
    }

    public function pembuat(): BelongsTo
    {
        return $this->belongsTo(Pengguna::class, 'dibuat_oleh');
    }

    public function details(): HasMany
    {
        return $this->hasMany(DetailPurchaseOrder::class, 'po_id');
    }

    public function penerimaan(): HasMany
    {
        return $this->hasMany(Penerimaan::class, 'po_id');
    }
}
