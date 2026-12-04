<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class DetailPurchaseOrder extends Model
{
    protected $table = 'detail_purchase_order';

    public $timestamps = false;

    /** @var list<string> */
    protected $fillable = [
        'po_id',
        'kode_barang',
        'jumlah_pesan',
        'harga_beli_satuan',
    ];

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'jumlah_pesan' => 'integer',
            'harga_beli_satuan' => 'float',
        ];
    }

    public function purchaseOrder(): BelongsTo
    {
        return $this->belongsTo(PurchaseOrder::class, 'po_id');
    }

    public function barang(): BelongsTo
    {
        return $this->belongsTo(Barang::class, 'kode_barang', 'kode');
    }

    public function subtotal(): float
    {
        return $this->jumlah_pesan * $this->harga_beli_satuan;
    }
}
