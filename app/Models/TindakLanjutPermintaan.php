<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class TindakLanjutPermintaan extends Model
{
    public const PRIORITAS = ['Tinggi', 'Sedang', 'Rendah'];

    public const STATUS = ['Diproses', 'Terpenuhi', 'Ditolak'];

    protected $table = 'tindak_lanjut_permintaan';

    protected $fillable = [
        'permintaan_id',
        'prioritas',
        'status',
        'alasan',
    ];

    protected function casts(): array
    {
        return [
            'permintaan_id' => 'integer',
        ];
    }
}
