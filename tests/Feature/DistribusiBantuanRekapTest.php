<?php

namespace Tests\Feature;

use App\Models\DistribusiBantuan;
use App\Models\StokPosko;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class DistribusiBantuanRekapTest extends TestCase
{
    use RefreshDatabase;

    public function test_admin_dapat_melihat_rekap_per_posko_dan_relawan_ditolak(): void
    {
        $stokPoskoUtama = $this->buatStok(1, 'Posko Utama');
        $stokPoskoUtara = $this->buatStok(2, 'Posko Sektor Utara');
        $this->buatDistribusi($stokPoskoUtama, 1, 5);
        $this->buatDistribusi($stokPoskoUtama, 1, 2);
        $this->buatDistribusi($stokPoskoUtara, 2, 4);

        $this->actingAs(User::factory()->create())
            ->get(route('admin.distribusi-bantuan.index'))
            ->assertOk()
            ->assertSee('Rekap per Posko dan Barang')
            ->assertSee('Posko Utama')
            ->assertSee('Posko Sektor Utara')
            ->assertSee('7 karung')
            ->assertSee('4 karung');

        $this->actingAs(User::factory()->relawanPosko(1)->create())
            ->get(route('admin.distribusi-bantuan.index'))
            ->assertForbidden();
    }

    private function buatStok(int $poskoId, string $namaPosko): StokPosko
    {
        return StokPosko::create([
            'posko_id' => $poskoId,
            'nama_posko' => $namaPosko,
            'kode_barang' => 'BRG-'.$poskoId,
            'nama_barang' => 'Beras',
            'kategori' => 'Pangan',
            'satuan' => 'karung',
            'jumlah_stok' => 20,
            'batas_minimum' => 2,
        ]);
    }

    private function buatDistribusi(StokPosko $stok, int $poskoId, int $jumlah): void
    {
        DistribusiBantuan::create([
            'posko_id' => $poskoId,
            'tanggal_distribusi' => '2026-12-15',
            'penerima' => 'Warga terdampak',
            'stok_posko_id' => $stok->id,
            'jumlah' => $jumlah,
        ]);
    }
}
