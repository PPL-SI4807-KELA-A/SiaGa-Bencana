<?php

namespace Database\Seeders;

use App\Models\Pengumuman;
use Illuminate\Database\Seeder;

/**
 * Data simulasi pengumuman (DAHIF-13).
 * Jalankan: php artisan db:seed --class=PengumumanSeeder
 */
class PengumumanSeeder extends Seeder
{
    public function run(): void
    {
        $rows = [
            ['Banjir Bojongsoang: hindari Jalan Raya Sapan', 'Ketinggian air mencapai 50 cm. Warga diminta memakai jalur alternatif lewat Terusan Bojongsoang.', 'Peringatan', '2026-12-03', 'Tayang'],
            ['Posko Taman Air siap menerima pengungsi', 'Posko Pengungsian Taman Air Bojongsoang masih memiliki kapasitas. Bawa dokumen identitas bila ada.', 'Informasi Posko', '2026-12-02', 'Tayang'],
            ['Penyaluran bantuan sembako di Dayeuhkolot', 'Bantuan sembako dibagikan di Balai Desa Dayeuhkolot mulai pukul 09.00 WIB.', 'Bantuan', '2026-12-01', 'Tayang'],
            ['Rencana pengumuman evakuasi (draf)', 'Draf pengumuman, belum tampil di halaman warga.', 'Peringatan', '2026-12-04', 'Draf'],
            ['Pengumuman lama (arsip)', 'Pengumuman ini sudah tidak berlaku dan tidak tampil di halaman warga.', 'Informasi Posko', '2026-11-20', 'Arsip'],
        ];

        foreach ($rows as [$judul, $isi, $kategori, $tanggal, $status]) {
            Pengumuman::updateOrCreate(
                ['judul' => $judul],
                ['isi' => $isi, 'kategori' => $kategori, 'tanggal_tayang' => $tanggal, 'status' => $status]
            );
        }
    }
}