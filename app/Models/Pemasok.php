<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Pemasok extends Model
{
    protected $table = 'pemasok';

    public $timestamps = false;

    /** @var list<string> */
    protected $fillable = [
        'nama',
        'kontak',
        'alamat',
        'tempo_default_hari',
    ];

    public function purchaseOrders(): HasMany
    {
        return $this->hasMany(PurchaseOrder::class, 'pemasok_id');
    }

    public function penerimaan(): HasMany
    {
        return $this->hasMany(Penerimaan::class, 'pemasok_id');
    }

    public function returPemasok(): HasMany
    {
        return $this->hasMany(ReturPemasok::class, 'pemasok_id');
    }
}
