<?php

namespace Database\Seeders;

use App\Models\KontakLayanan;
use Illuminate\Database\Seeder;

/**
 * Data simulasi kontak layanan darurat (DAHIF-14).
 * Jalankan: php artisan db:seed --class=KontakLayananSeeder
 */
class KontakLayananSeeder extends Seeder
{
    public function run(): void
    {
        $rows = [
            ['Ambulans Puskesmas Bojongsoang', 'Ambulans', '022-5951111', 'Bojongsoang', true],
            ['Pemadam Kebakaran Kabupaten Bandung', 'Pemadam Kebakaran', '022-5952222', 'Dayeuhkolot', true],
            ['Polsek Bojongsoang', 'Kepolisian', '022-5953333', 'Bojongsoang', true],
            ['Tim SAR Kabupaten Bandung', 'SAR', '022-5954444', null, true],
            ['RSUD Dayeuhkolot', 'Rumah Sakit', '022-5955555', 'Dayeuhkolot', true],
            ['Kontak lama (nonaktif)', 'Lainnya', '022-5956666', 'Citeureup', false],
        ];

        foreach ($rows as [$nama, $jenis, $telepon, $desa, $aktif]) {
            KontakLayanan::updateOrCreate(
                ['nama_instansi' => $nama],
                ['jenis_layanan' => $jenis, 'nomor_telepon' => $telepon, 'desa_kelurahan' => $desa, 'aktif' => $aktif]
            );
        }
    }
}