<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class PenerimaanLogistik extends Model
{
    protected $table = 'penerimaan_logistik';

    protected $fillable = [
        'posko_id',
        'stok_posko_id',
        'sumber_bantuan_id',
        'jumlah',
    ];

    protected function casts(): array
    {
        return [
            'posko_id' => 'integer',
            'stok_posko_id' => 'integer',
            'sumber_bantuan_id' => 'integer',
            'jumlah' => 'integer',
        ];
    }

    public function stokPosko(): BelongsTo
    {
        return $this->belongsTo(StokPosko::class, 'stok_posko_id');
    }

    public function sumberBantuan(): BelongsTo
    {
        return $this->belongsTo(SumberBantuan::class, 'sumber_bantuan_id');
    }
}
