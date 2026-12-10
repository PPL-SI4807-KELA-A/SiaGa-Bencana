<?php

namespace Database\Seeders;

use App\Models\KondisiMedis;
use App\Models\Pengungsi;
use Illuminate\Database\Seeder;

/**
 * Data simulasi catatan pemeriksaan. Jalankan PengungsiSeeder lebih dulu:
 *   php artisan db:seed --class=PengungsiSeeder
 *   php artisan db:seed --class=KondisiMedisSeeder
 */
class KondisiMedisSeeder extends Seeder
{
    public function run(): void
    {
        // [nama pengungsi di posko 1, hari lalu, keluhan, tingkat, tindakan]
        $rows = [
            ['Siti Aminah', 3, 'Tekanan darah tinggi dan pusing', 'Sedang', 'Diberi obat hipertensi dan istirahat'],
            ['Siti Aminah', 0, 'Sesak napas dan nyeri dada', 'Berat', 'Dipantau tiap jam, disiapkan rujukan puskesmas'],
            ['Ujang Sopandi', 1, 'Luka kaki terinfeksi dan demam', 'Berat', 'Luka dibersihkan, antibiotik, dipantau tenaga medis'],
            ['Muhammad Rizky', 2, 'Diare dan dehidrasi', 'Berat', 'Cairan oralit, dirujuk ke fasilitas kesehatan'],
            ['Dewi Lestari', 1, 'Batuk pilek ringan', 'Ringan', 'Obat batuk dan banyak minum air hangat'],
            ['Nadia Putri', 2, 'Demam sejak semalam', 'Sedang', 'Kompres dan obat penurun panas'],
            ['Aisyah Zahra', 0, 'Ruam kulit akibat air banjir', 'Ringan', 'Salep kulit dan menjaga kebersihan'],
        ];

        foreach ($rows as [$nama, $hariLalu, $keluhan, $tingkat, $tindakan]) {
            $pengungsi = Pengungsi::query()->where('posko_id', 1)->where('nama', $nama)->first();

            if (! $pengungsi) {
                continue;
            }

            KondisiMedis::updateOrCreate(
                [
                    'pengungsi_id' => $pengungsi->id,
                    'tanggal_periksa' => now()->subDays($hariLalu)->toDateString(),
                    'keluhan' => $keluhan,
                ],
                ['tingkat_kondisi' => $tingkat, 'tindakan' => $tindakan],
            );
        }
    }
}
