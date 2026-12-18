<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class VerifikasiLaporan extends Model
{
    public const TERVERIFIKASI = 'Terverifikasi';
    public const DITOLAK = 'Ditolak';

    protected $table = 'verifikasi_laporan';

    protected $fillable = [
        'laporan_kejadian_id', 'user_id', 'hasil', 'prioritas', 'alasan', 'catatan_internal',
    ];

    public function laporan()
    {
        return $this->belongsTo(LaporanKejadian::class, 'laporan_kejadian_id');
    }
}