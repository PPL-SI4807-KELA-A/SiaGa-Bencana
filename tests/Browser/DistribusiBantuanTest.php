<?php

namespace Tests\Browser;

use App\Models\DistribusiBantuan;
use App\Models\StokPosko;
use App\Models\User;
use Illuminate\Foundation\Testing\DatabaseMigrations;
use Laravel\Dusk\Browser;
use Tests\DuskTestCase;

class DistribusiBantuanTest extends DuskTestCase
{
    use DatabaseMigrations;

    public function test_relawan_mengelola_distribusi_dan_admin_melihat_rekap_dari_browser(): void
    {
        $relawan = User::factory()->relawanPosko(1)->create();
        $admin = User::factory()->create();
        $stok = StokPosko::create([
            'posko_id' => 1,
            'nama_posko' => 'Posko Bojongsoang Dusk',
            'barang_id' => null,
            'kode_barang' => 'DUSK-DIST-001',
            'nama_barang' => 'Air Mineral Distribusi Dusk',
            'kategori' => 'Pangan',
            'satuan' => 'karton',
            'jumlah_stok' => 10,
            'batas_minimum' => 2,
            'memiliki_transaksi' => false,
        ]);

        $this->browse(function (Browser $browser) use ($relawan, $admin, $stok): void {
            $browser->loginAs($relawan)
                ->visitRoute('distribusi-bantuan.index')
                ->assertSee('Catat Distribusi')
                ->type('penerima', 'Keluarga Dusk')
                ->select('stok_posko_id', (string) $stok->id)
                ->type('jumlah', '3')
                ->press('Simpan Distribusi')
                ->waitForText('Distribusi bantuan berhasil dicatat dan stok diperbarui.')
                ->assertSee('3 karton');

            $distribusi = DistribusiBantuan::query()
                ->where('penerima', 'Keluarga Dusk')
                ->firstOrFail();

            $browser->clickLink('Ubah')
                ->clear('jumlah')
                ->type('jumlah', '4')
                ->press('Simpan Perubahan')
                ->waitForText('Catatan distribusi berhasil diperbarui dan stok disesuaikan.')
                ->visitRoute('stok-posko.index')
                ->assertSee('6 karton')
                ->visitRoute('distribusi-bantuan.edit', $distribusi)
                ->clear('jumlah')
                ->type('jumlah', '99')
                ->press('Simpan Perubahan')
                ->waitForText('Jumlah distribusi melebihi stok yang tersedia.')
                ->assertSee('Jumlah distribusi melebihi stok yang tersedia.')
                ->loginAs($admin)
                ->visitRoute('admin.distribusi-bantuan.index')
                ->assertSee('Posko Bojongsoang Dusk')
                ->assertSee('Air Mineral Distribusi Dusk')
                ->assertSee('4 karton')
                ->loginAs($relawan)
                ->visitRoute('distribusi-bantuan.index')
                ->press('Hapus')
                ->acceptDialog()
                ->waitForText('Catatan distribusi dihapus dan stok telah dikembalikan.');
        });

        $this->assertDatabaseMissing('distribusi_bantuan', [
            'posko_id' => 1,
            'penerima' => 'Keluarga Dusk',
        ]);
        $this->assertDatabaseHas('stok_poskos', [
            'id' => $stok->id,
            'jumlah_stok' => 10,
        ]);
    }
}
