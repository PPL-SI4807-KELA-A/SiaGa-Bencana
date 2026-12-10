<?php

namespace Tests\Browser;

use App\Models\PermintaanMendesak;
use App\Models\User;
use Illuminate\Foundation\Testing\DatabaseMigrations;
use Laravel\Dusk\Browser;
use Tests\DuskTestCase;

class TindakLanjutPermintaanTest extends DuskTestCase
{
    use DatabaseMigrations;

    public function test_admin_menambah_mengubah_dan_menghapus_tindak_lanjut_dari_browser(): void
    {
        $admin = User::factory()->create();
        $permintaan = PermintaanMendesak::create([
            'jenis_kebutuhan' => 'Air bersih Dusk',
            'perkiraan_jumlah' => 40,
            'lokasi' => 'Desa Uji Dusk',
            'nomor_kontak' => '+628123456789',
            'posko' => 'Posko Uji Dusk',
        ]);

        $this->browse(function (Browser $browser) use ($admin, $permintaan): void {
            $browser->loginAs($admin)
                ->visitRoute('tindak-lanjut-permintaan.index')
                ->assertSee('Antrean Tindak Lanjut Permintaan')
                ->assertSee($permintaan->kode_pelacakan)
                ->clickLink('Tambah Tindak Lanjut')
                ->assertPathIs(parse_url(route('tindak-lanjut-permintaan.create'), PHP_URL_PATH))
                ->select('permintaan_id', (string) $permintaan->id)
                ->select('prioritas', 'Sedang')
                ->select('status', 'Diproses')
                ->press('Simpan Tindak Lanjut')
                ->waitForText('Tindak lanjut permintaan berhasil ditambahkan.')
                ->assertSee($permintaan->kode_pelacakan)
                ->assertSee('Sedang')
                ->assertSee('Diproses')
                ->clickLink('Ubah')
                ->select('prioritas', 'Tinggi')
                ->select('status', 'Ditolak')
                ->press('Simpan Perubahan')
                ->waitForText('Alasan wajib diisi jika status Ditolak.')
                ->assertSee('Alasan wajib diisi jika status Ditolak.')
                ->type('alasan', 'Kebutuhan belum tersedia di posko.')
                ->press('Simpan Perubahan')
                ->waitForText('Tindak lanjut permintaan berhasil diperbarui.')
                ->assertSee('Tinggi')
                ->assertSee('Ditolak')
                ->press('Hapus')
                ->acceptDialog()
                ->waitForText('Tindak lanjut permintaan berhasil dihapus.')
                ->assertSee($permintaan->kode_pelacakan)
                ->assertSee('Belum ditentukan')
                ->assertSee('Diajukan');
        });

        $this->assertDatabaseMissing('tindak_lanjut_permintaan', [
            'permintaan_id' => $permintaan->id,
        ]);
        $this->assertDatabaseHas('permintaan_mendesak', [
            'id' => $permintaan->id,
            'status' => 'Diajukan',
        ]);
    }
}
