<?php

namespace Tests\Concerns;

use Illuminate\Support\Facades\DB;

trait MembuatPengungsi
{
    private function buatPengungsi(int $poskoId, int $jumlah, string $status = 'Aktif'): void
    {
        DB::table('pengungsi')->insert(array_fill(0, $jumlah, [
            'posko_id' => $poskoId,
            'nama' => 'Warga Uji',
            'jenis_kelamin' => 'Perempuan',
            'kelompok_usia' => 'Dewasa',
            'alamat_asal' => 'Alamat Uji',
            'status' => $status,
            'created_at' => now(),
            'updated_at' => now(),
        ]));
    }
}
