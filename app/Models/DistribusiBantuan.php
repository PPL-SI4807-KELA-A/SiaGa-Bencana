<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class DistribusiBantuan extends Model
{
    protected $table = 'distribusi_bantuan';

    protected $fillable = [
        'posko_id',
        'tanggal_distribusi',
        'penerima',
        'stok_posko_id',
        'permintaan_mendesak_id',
        'jumlah',
    ];

    protected function casts(): array
    {
        return [
            'posko_id' => 'integer',
            'tanggal_distribusi' => 'date',
            'stok_posko_id' => 'integer',
            'permintaan_mendesak_id' => 'integer',
            'jumlah' => 'integer',
        ];
    }

    public function stokPosko(): BelongsTo
    {
        return $this->belongsTo(StokPosko::class, 'stok_posko_id');
    }

    public function permintaanMendesak(): BelongsTo
    {
        return $this->belongsTo(PermintaanMendesak::class, 'permintaan_mendesak_id');
    }
}
