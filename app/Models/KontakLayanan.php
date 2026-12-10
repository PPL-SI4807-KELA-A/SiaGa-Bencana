<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;

class KontakLayanan extends Model
{
    public const JENIS_LAYANAN = [
        'Ambulans',
        'Pemadam Kebakaran',
        'Kepolisian',
        'SAR',
        'Rumah Sakit',
        'Lainnya',
    ];

    protected $table = 'kontak_layanan';

    protected $fillable = [
        'nama_instansi',
        'jenis_layanan',
        'nomor_telepon',
        'desa_kelurahan',
        'aktif',
        'dicatat_oleh',
    ];

    protected function casts(): array
    {
        return [
            'aktif' => 'boolean',
        ];
    }

    public function setNamaInstansiAttribute($value): void
    {
        $this->attributes['nama_instansi'] = trim((string) $value);
    }

    public function setDesaKelurahanAttribute($value): void
    {
        $value = trim((string) $value);
        $this->attributes['desa_kelurahan'] = $value === '' ? null : $value;
    }

    public function scopeAktif(Builder $query): Builder
    {
        return $query->where('aktif', true);
    }
}