<?php

namespace Database\Seeders;

use App\Models\KontakDarurat;
use App\Models\Pengungsi;
use Illuminate\Database\Seeder;

class KontakDaruratSeeder extends Seeder
{
    public function run(): void
    {
        // [nama pengungsi, nama kontak, hubungan, nomor telepon fiktif]
        $rows = [
            ['Siti Aminah', 'Rahmat Hidayat', 'Anak', '081200000101'],
            ['Siti Aminah', 'Yuyun Hidayat', 'Anak', '081200000102'],
            ['Ujang Sopandi', 'Euis Sopandi', 'Istri', '081200000103'],
            ['Muhammad Rizky', 'Dewi Ayu', 'Ibu', '081200000104'],
            ['Dewi Lestari', 'Agus Lestari', 'Suami', '081200000105'],
            ['Nadia Putri', 'Dewi Lestari', 'Ibu', '081200000106'],
            ['Aisyah Zahra', 'Hendra Zahra', 'Ayah', '081200000107'],
        ];

        foreach ($rows as [$namaPengungsi, $namaKontak, $hubungan, $noTelepon]) {
            $pengungsi = Pengungsi::query()
                ->where('posko_id', 1)
                ->where('nama', $namaPengungsi)
                ->first();

            if (! $pengungsi) {
                continue;
            }

            KontakDarurat::updateOrCreate(
                [
                    'pengungsi_id' => $pengungsi->id,
                    'nama_kontak' => $namaKontak,
                ],
                [
                    'hubungan' => $hubungan,
                    'no_telepon' => $noTelepon,
                ],
            );
        }
    }
}
