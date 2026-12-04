<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;

class Pengguna extends Authenticatable
{
    use Notifiable;

    protected $table = 'pengguna';

    public $timestamps = false;

    /** @var list<string> */
    protected $fillable = [
        'nama',
        'username',
        'password_hash',
        'peran',
        'pemasok_id',
        'aktif',
    ];

    /** @var list<string> */
    protected $hidden = [
        'password_hash',
        'remember_token',
    ];

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'aktif' => 'boolean',
        ];
    }

    public function getAuthPasswordName(): string
    {
        return 'password_hash';
    }

    public function getAuthPassword(): string
    {
        return $this->password_hash;
    }

    public function pemasok(): BelongsTo
    {
        return $this->belongsTo(Pemasok::class, 'pemasok_id');
    }

    public function shifts(): HasMany
    {
        return $this->hasMany(Shift::class, 'kasir_id');
    }

    public function jejakPerubahan(): HasMany
    {
        return $this->hasMany(JejakPerubahan::class, 'pengguna_id');
    }

    public function hasRole(string ...$roles): bool
    {
        return in_array($this->peran, $roles, true);
    }

    public function dashboardRouteName(): string
    {
        return match ($this->peran) {
            'pemilik' => 'pemilik.dashboard',
            'admin_gudang' => 'barang.index',
            'kasir' => 'kasir.index',
            'pemasok' => 'pemasok.portal',
            default => 'login',
        };
    }

    public function roleLabel(): string
    {
        return match ($this->peran) {
            'pemilik' => 'Pemilik',
            'admin_gudang' => 'Admin Gudang',
            'kasir' => 'Kasir',
            'pemasok' => 'Pemasok',
            default => ucfirst($this->peran),
        };
    }
}
