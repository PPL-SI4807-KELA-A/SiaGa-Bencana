<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Facades\Storage;

class LaporanKejadian extends Model
{
    public const MENUNGGU = 'Menunggu Verifikasi';

    protected $table = 'laporan_kejadian';

    protected $fillable = [
        'kode_pelacakan', 'kategori_bencana_id', 'waktu_kejadian', 'lokasi',
        'desa_kelurahan', 'ketinggian_air', 'deskripsi', 'nama_pelapor',
        'kontak_pelapor', 'foto',
    ];

    protected $casts = ['waktu_kejadian' => 'datetime'];

    public function kategori()
    {
        return $this->belongsTo(KategoriBencana::class, 'kategori_bencana_id');
    }

    // URL foto: disk "public" lewat /storage (lokal), disk lain (Supabase Storage) lewat URL disk.
    public function getFotoUrlAttribute(): ?string
    {
        if (! $this->foto) {
            return null;
        }

        $disk = config('filesystems.foto_disk');

        return $disk === 'public'
            ? asset('storage/' . $this->foto)
            : Storage::disk($disk)->url($this->foto);
    }

    public static function buatKode(): string
    {
        do {
            $kode = 'LAP-' . now()->format('ym') . '-' . str_pad((string) random_int(0, 9999), 4, '0', STR_PAD_LEFT);
        } while (static::where('kode_pelacakan', $kode)->exists());

        return $kode;
    }

    // Status dibaca dari verifikasi terakhir (tabel milik PBI-18), tidak disimpan di sini.
    public function getStatusAttribute(): string
    {
        if (! Schema::hasTable('verifikasi_laporan')) {
            return self::MENUNGGU;
        }

        $hasil = DB::table('verifikasi_laporan')
            ->where('laporan_kejadian_id', $this->id)
            ->orderByDesc('id')
            ->value('hasil');

        return $hasil ?: self::MENUNGGU;
    }

    public function sudahDiverifikasi(): bool
    {
        return $this->status !== self::MENUNGGU;
    }
    public function verifikasi()
    {
    return $this->hasOne(VerifikasiLaporan::class, 'laporan_kejadian_id');
    }
}