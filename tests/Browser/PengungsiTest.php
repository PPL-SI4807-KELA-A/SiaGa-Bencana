<?php

namespace Tests\Browser;

use App\Models\Pengungsi;
use Database\Seeders\PetugasSeeder;
use Illuminate\Foundation\Testing\DatabaseMigrations;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\RateLimiter;
use Laravel\Dusk\Browser;
use Tests\DuskTestCase;

/**
 * Strategi: black-box end-to-end dengan Laravel Dusk.
 *
 * Menguji pengelolaan data oleh relawan, validasi NIK, serta pencarian
 * pengungsi pada posko relawan.
 */
class PengungsiTest extends DuskTestCase
{
    use DatabaseMigrations;

    protected function setUp(): void
    {
        parent::setUp();

        RateLimiter::clear(sha1('|127.0.0.1'));

        foreach ([1 => 'Bojongsoang', 2 => 'Dayeuhkolot'] as $id => $nama) {
            DB::table('posko')->insert([
                'id' => $id,
                'nama_posko' => 'Posko Dusk '.$nama,
                'alamat' => 'Jl. '.$nama,
                'desa_kelurahan' => $nama,
                'kecamatan' => $nama,
                'penanggung_jawab' => 'Petugas Uji',
                'kapasitas' => 100,
                'jumlah_terisi' => 0,
                'status_operasional' => 'Beroperasi',
                'is_aktif' => true,
                'created_at' => now(),
                'updated_at' => now(),
            ]);
        }

        $this->seed(PetugasSeeder::class);
    }

    public function test_relawan_mengelola_pengungsi_di_poskonya(): void
    {
        $this->browse(function (Browser $browser) {
            $this->masukSebagaiRelawan($browser)
                ->visit('/relawan/pengungsi')
                ->press('Tambah Pengungsi')
                ->waitFor('#modalPengungsi.show')
                ->pause(500)
                ->type('#nama', 'Hendra Gunawan')
                ->select('#kelompok_usia', 'Dewasa')
                ->type('#alamat_asal', 'Jl. Cijagra No. 12')
                ->press('Simpan Pengungsi')
                ->waitForText('Data pengungsi berhasil ditambahkan.')
                ->assertSee('Hendra Gunawan')
                ->click('[aria-label="Ubah Hendra Gunawan"]')
                ->waitFor('#modalPengungsi.show')
                ->pause(500)
                ->select('#status', 'Dirujuk ke Fasilitas Kesehatan')
                ->press('Simpan Pengungsi')
                ->waitForText('Data pengungsi berhasil diperbarui.')
                ->assertSee('Dirujuk ke Fasilitas Kesehatan')
                ->click('[aria-label="Hapus Hendra Gunawan"]')
                ->waitFor('#modalHapus.show')
                ->press('Ya, Hapus')
                ->waitForText('Data pengungsi berhasil dihapus.');
        });
    }

    public function test_nik_tidak_valid_ditolak(): void
    {
        $this->browse(function (Browser $browser) {
            $this->masukSebagaiRelawan($browser)
                ->visit('/relawan/pengungsi')
                ->press('Tambah Pengungsi')
                ->waitFor('#modalPengungsi.show')
                ->pause(500)
                ->type('#nama', 'Dewi Lestari')
                ->select('#kelompok_usia', 'Dewasa')
                ->type('#alamat_asal', 'Jl. Cijagra No. 13')
                ->type('#nik', '12345')
                ->press('Simpan Pengungsi')
                ->waitForText('NIK harus 16 digit angka.')
                ->assertSee('NIK harus 16 digit angka.');
        });
    }

    public function test_relawan_mencari_pengungsi_di_poskonya(): void
    {
        foreach (['Budi Santoso', 'Ujang Sopandi'] as $nama) {
            Pengungsi::create([
                'posko_id' => 1,
                'nama' => $nama,
                'jenis_kelamin' => 'Laki-laki',
                'kelompok_usia' => 'Dewasa',
                'alamat_asal' => 'Jl. Cijagra',
                'status' => 'Aktif',
            ]);
        }

        $this->browse(function (Browser $browser) {
            $this->masukSebagaiRelawan($browser)
                ->visit('/relawan/pengungsi?q=Budi')
                ->assertSee('Budi Santoso')
                ->assertDontSee('Ujang Sopandi');
        });
    }

    private function masukSebagaiRelawan(Browser $browser): Browser
    {
        return $browser->visit('/posko')
            ->deleteCookie(config('session.cookie'))
            ->visit('/login')
            ->type('#email', 'relawan.bojongsoang@siagabencana.test')
            ->type('#password', 'password')
            ->press('Masuk')
            ->waitForLocation('/dasbor');
    }
}
