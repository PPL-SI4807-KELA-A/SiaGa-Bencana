<?php

namespace Tests\Feature;

use App\Models\PenerimaanLogistik;
use App\Models\StokPosko;
use App\Models\SumberBantuan;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class PenerimaanLogistikTest extends TestCase
{
    use RefreshDatabase;

    private int $nomorTes = 0;

    private function relawan(int $poskoId = 1): User
    {
        return User::factory()->relawanPosko($poskoId)->create();
    }

    private function sumber(bool $aktif = true): SumberBantuan
    {
        $nomor = ++$this->nomorTes;

        return SumberBantuan::create([
            'nama' => "Donatur {$nomor}",
            'jenis' => 'komunitas',
            'kontak' => '081234567890',
            'aktif' => $aktif,
        ]);
    }

    private function stok(int $poskoId = 1): StokPosko
    {
        $nomor = ++$this->nomorTes;

        return StokPosko::create([
            'posko_id' => $poskoId,
            'nama_posko' => "Posko {$poskoId}",
            'barang_id' => null,
            'kode_barang' => "TEST-{$nomor}",
            'nama_barang' => 'Air Mineral',
            'kategori' => 'pangan',
            'satuan' => 'karton',
            'jumlah_stok' => 10,
            'batas_minimum' => 2,
            'memiliki_transaksi' => false,
        ]);
    }

    public function test_relawan_mencatat_penerimaan_dan_stok_bertambah(): void
    {
        $sumber = $this->sumber();
        $stok = $this->stok();

        $this->actingAs($this->relawan())
            ->post(route('penerimaan-logistik.store'), [
                'sumber_bantuan_id' => $sumber->id,
                'stok_posko_id' => $stok->id,
                'jumlah' => 5,
            ])
            ->assertRedirect(route('penerimaan-logistik.index'))
            ->assertSessionHas('success');

        $this->assertDatabaseHas('penerimaan_logistik', [
            'posko_id' => 1,
            'stok_posko_id' => $stok->id,
            'sumber_bantuan_id' => $sumber->id,
            'jumlah' => 5,
        ]);
        $this->assertDatabaseHas('stok_poskos', [
            'id' => $stok->id,
            'jumlah_stok' => 15,
            'memiliki_transaksi' => true,
        ]);
    }

    public function test_relawan_hanya_melihat_riwayat_dari_poskonya(): void
    {
        $sumber = $this->sumber();
        $stokSendiri = $this->stok(1);
        $stokLain = $this->stok(2);

        PenerimaanLogistik::create([
            'posko_id' => 1,
            'stok_posko_id' => $stokSendiri->id,
            'sumber_bantuan_id' => $sumber->id,
            'jumlah' => 3,
        ]);
        PenerimaanLogistik::create([
            'posko_id' => 2,
            'stok_posko_id' => $stokLain->id,
            'sumber_bantuan_id' => $sumber->id,
            'jumlah' => 7,
        ]);

        $this->actingAs($this->relawan(1))
            ->get(route('penerimaan-logistik.index'))
            ->assertOk()
            ->assertSee('Air Mineral')
            ->assertSee('3 karton')
            ->assertDontSee('7 karton');
    }

    public function test_relawan_tidak_bisa_menerima_barang_dari_posko_lain(): void
    {
        $sumber = $this->sumber();
        $stokLain = $this->stok(2);

        $this->actingAs($this->relawan(1))
            ->post(route('penerimaan-logistik.store'), [
                'sumber_bantuan_id' => $sumber->id,
                'stok_posko_id' => $stokLain->id,
                'jumlah' => 5,
            ])
            ->assertSessionHasErrors('stok_posko_id');

        $this->assertDatabaseMissing('penerimaan_logistik', [
            'stok_posko_id' => $stokLain->id,
        ]);
        $this->assertDatabaseHas('stok_poskos', [
            'id' => $stokLain->id,
            'jumlah_stok' => 10,
        ]);
    }

    public function test_sumber_nonaktif_dan_jumlah_tidak_valid_ditolak(): void
    {
        $sumber = $this->sumber(aktif: false);
        $stok = $this->stok();

        $this->actingAs($this->relawan())
            ->post(route('penerimaan-logistik.store'), [
                'sumber_bantuan_id' => $sumber->id,
                'stok_posko_id' => $stok->id,
                'jumlah' => 0,
            ])
            ->assertSessionHasErrors(['sumber_bantuan_id', 'jumlah']);

        $this->assertDatabaseMissing('penerimaan_logistik', ['stok_posko_id' => $stok->id]);
        $this->assertDatabaseHas('stok_poskos', ['id' => $stok->id, 'jumlah_stok' => 10]);
    }
}
