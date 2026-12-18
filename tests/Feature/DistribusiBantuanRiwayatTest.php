<?php

namespace Tests\Feature;

use App\Models\DistribusiBantuan;
use App\Models\StokPosko;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class DistribusiBantuanRiwayatTest extends TestCase
{
    use RefreshDatabase;

    public function test_relawan_dapat_mencari_riwayat_dengan_rentang_tanggal_posko_sendiri(): void
    {
        $relawan = User::factory()->relawanPosko(11)->create();
        $beras = $this->buatStok(11, 'BRG-001', 'Beras');
        $selimut = $this->buatStok(11, 'SND-001', 'Selimut Tebal');
        $berasPoskoLain = $this->buatStok(22, 'BRG-002', 'Beras');

        $this->buatDistribusi($beras, 11, 'Keluarga Mawar', '2026-12-10');
        $this->buatDistribusi($selimut, 11, 'Posko Sehat', '2026-12-12');
        $this->buatDistribusi($berasPoskoLain, 22, 'Posko Sehat', '2026-12-12');

        $this->actingAs($relawan)
            ->get(route('distribusi-bantuan.index', [
                'cari' => 'Posko Sehat',
                'tanggal_mulai' => '2026-12-11',
                'tanggal_selesai' => '2026-12-13',
            ]))
            ->assertOk()
            ->assertSee('Posko Sehat')
            ->assertDontSee('<td>Keluarga Mawar</td>', false);
    }

    private function buatStok(int $poskoId, string $kode, string $nama): StokPosko
    {
        return StokPosko::create([
            'posko_id' => $poskoId,
            'nama_posko' => 'Posko '.$poskoId,
            'kode_barang' => $kode,
            'nama_barang' => $nama,
            'kategori' => 'Logistik',
            'satuan' => 'unit',
            'jumlah_stok' => 10,
            'batas_minimum' => 1,
        ]);
    }

    private function buatDistribusi(StokPosko $stok, int $poskoId, string $penerima, string $tanggal): void
    {
        DistribusiBantuan::create([
            'posko_id' => $poskoId,
            'tanggal_distribusi' => $tanggal,
            'penerima' => $penerima,
            'stok_posko_id' => $stok->id,
            'jumlah' => 2,
        ]);
    }
}
