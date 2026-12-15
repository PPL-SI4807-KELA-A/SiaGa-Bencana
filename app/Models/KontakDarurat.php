<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Casts\Attribute;
use Illuminate\Database\Eloquent\Model;

class KontakDarurat extends Model
{
    public const SARAN_HUBUNGAN = [
        'Suami',
        'Istri',
        'Ayah',
        'Ibu',
        'Anak',
        'Saudara',
        'Kerabat',
        'Tetangga',
    ];

    protected $table = 'kontak_darurat';

    protected $fillable = [
        'pengungsi_id',
        'nama_kontak',
        'hubungan',
        'no_telepon',
    ];

    protected function namaKontak(): Attribute
    {
        return Attribute::make(set: fn ($value) => trim((string) $value));
    }

    protected function hubungan(): Attribute
    {
        return Attribute::make(set: fn ($value) => trim((string) $value));
    }
}
