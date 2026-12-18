<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;

class Pengumuman extends Model
{
    public const KATEGORI = [
        'Peringatan',
        'Informasi Posko',
        'Bantuan',
    ];

    public const STATUS = [
        'Draf',
        'Tayang',
        'Arsip',
    ];

    public const WARNA_KATEGORI = [
        'Peringatan' => 'bg-danger',
        'Informasi Posko' => 'bg-info text-dark',
        'Bantuan' => 'bg-success',
    ];

    public const WARNA_STATUS = [
        'Draf' => 'bg-warning text-dark',
        'Tayang' => 'bg-success',
        'Arsip' => 'bg-secondary',
    ];

    // Nama tabel ditulis eksplisit karena pluralisasi bawaan Laravel tidak cocok
    // untuk kata "pengumuman".
    protected $table = 'pengumuman';

    protected $fillable = [
        'judul',
        'isi',
        'kategori',
        'tanggal_tayang',
        'status',
        'dicatat_oleh',
    ];

    protected function casts(): array
    {
        return [
            'tanggal_tayang' => 'date',
        ];
    }

    public function setJudulAttribute($value): void
    {
        $this->attributes['judul'] = trim((string) $value);
    }

    public function setIsiAttribute($value): void
    {
        $this->attributes['isi'] = trim((string) $value);
    }

    public function scopeTayang(Builder $query): Builder
    {
        return $query->where('status', 'Tayang');
    }
}