<?php

namespace Tests\Browser;

use App\Models\StokPosko;
use App\Models\SumberBantuan;
use App\Models\User;
use Illuminate\Foundation\Testing\DatabaseMigrations;
use Laravel\Dusk\Browser;
use Tests\DuskTestCase;

class PenerimaanLogistikTest extends DuskTestCase
{
    use DatabaseMigrations;

    public function test_relawan_mencatat_penerimaan_dari_browser(): void
    {
        $relawan = User::factory()->relawanPosko(1)->create();
        $sumber = SumberBantuan::create([
            'nama' => 'Donatur Dusk',
            'jenis' => 'komunitas',
            'kontak' => '081234567890',
            'aktif' => true,
        ]);
        $stok = StokPosko::create([
            'posko_id' => 1,
            'nama_posko' => 'Posko Bojongsoang',
            'barang_id' => null,
            'kode_barang' => 'DUSK-001',
            'nama_barang' => 'Air Mineral Dusk',
            'kategori' => 'pangan',
            'satuan' => 'karton',
            'jumlah_stok' => 10,
            'batas_minimum' => 2,
            'memiliki_transaksi' => false,
        ]);

        $this->browse(function (Browser $browser) use ($relawan, $sumber, $stok): void {
            $browser->loginAs($relawan)
                ->visitRoute('penerimaan-logistik.index')
                ->assertSee('Catat Penerimaan')
                ->select('sumber_bantuan_id', (string) $sumber->id)
                ->select('stok_posko_id', (string) $stok->id)
                ->type('jumlah', '5')
                ->press('Simpan Penerimaan')
                ->waitForText('Penerimaan logistik berhasil dicatat dan stok diperbarui.')
                ->visitRoute('stok-posko.index')
                ->assertSee('Air Mineral Dusk')
                ->assertSee('15 karton');
        });
    }
}
