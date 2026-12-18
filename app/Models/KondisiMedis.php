<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Casts\Attribute;
use Illuminate\Database\Eloquent\Model;

class KondisiMedis extends Model
{
    public const TINGKAT = ['Ringan', 'Sedang', 'Berat'];

    public const WARNA = [
        'Ringan' => 'pill-aktif',
        'Sedang' => 'pill-warn',
        'Berat' => 'pill-berat',
    ];

    protected $table = 'kondisi_medis';

    protected $fillable = [
        'pengungsi_id',
        'tanggal_periksa',
        'keluhan',
        'tingkat_kondisi',
        'tindakan',
        'dicatat_oleh',
    ];

    protected function keluhan(): Attribute
    {
        return Attribute::make(set: fn ($v) => trim((string) $v));
    }

    protected function tindakan(): Attribute
    {
        return Attribute::make(set: fn ($v) => trim((string) $v));
    }

    /** Catatan pemeriksaan paling baru milik satu pengungsi (tanggal, lalu id). */
    public static function terkini(int $pengungsiId): ?self
    {
        return static::query()
            ->where('pengungsi_id', $pengungsiId)
            ->orderByDesc('tanggal_periksa')
            ->orderByDesc('id')
            ->first();
    }
}
