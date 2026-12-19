<?php

namespace Tests\Browser;

use App\Models\SumberBantuan;
use Database\Seeders\PetugasSeeder;
use Illuminate\Foundation\Testing\DatabaseMigrations;
use Illuminate\Support\Facades\RateLimiter;
use Laravel\Dusk\Browser;
use Tests\DuskTestCase;

/**
 * Strategi: black-box end-to-end dengan Laravel Dusk.
 *
 * Partisi:
 * - Admin BPBD yang login dapat mengelola sumber bantuan.
 * - Tamu tanpa login tidak dapat membuka halaman pengelolaan.
 * - Nama, jenis, dan kontak wajib diisi; nama yang sama pada jenis
 *   yang sama ditolak.
 *
 * Skenario:
 * - Admin berhasil menambahkan sumber bantuan.
 * - Nama duplikat ditolak dengan validasi.
 * - Tamu diarahkan ke halaman login.
 */
class SumberBantuanTest extends DuskTestCase
{
    use DatabaseMigrations;

    protected function setUp(): void
    {
        parent::setUp();

        RateLimiter::clear(sha1('|127.0.0.1'));
        $this->seed(PetugasSeeder::class);
    }

    public function test_admin_menambah_sumber_bantuan(): void
    {
        $this->browse(function (Browser $browser) {
            $this->masukSebagaiAdmin($browser);

            $browser->visitRoute('sumber-bantuan.create')
                ->type('#nama', 'PMI Dusk Bojongsoang')
                ->select('#jenis', 'komunitas')
                ->type('#kontak', '022-5959012')
                ->press('Simpan')
                ->waitForLocation('/sumber-bantuan')
                ->assertSee('Sumber bantuan berhasil ditambahkan.')
                ->assertSee('PMI Dusk Bojongsoang');
        });

        $this->assertDatabaseHas('sumber_bantuan', [
            'nama' => 'PMI Dusk Bojongsoang',
            'jenis' => 'komunitas',
            'kontak' => '022-5959012',
            'aktif' => true,
        ]);
    }

    public function test_nama_sumber_bantuan_duplikat_ditolak(): void
    {
        SumberBantuan::create([
            'nama' => 'PMI Dusk Bojongsoang',
            'jenis' => 'komunitas',
            'kontak' => '022-5959012',
            'aktif' => true,
        ]);

        $this->browse(function (Browser $browser) {
            $this->masukSebagaiAdmin($browser);

            $browser->visitRoute('sumber-bantuan.create')
                ->type('#nama', 'pmi dusk bojongsoang')
                ->select('#jenis', 'komunitas')
                ->type('#kontak', '022-5959999')
                ->press('Simpan')
                ->waitFor('#nama.is-invalid')
                ->assertPresent('#nama.is-invalid');
        });

        $this->assertDatabaseCount('sumber_bantuan', 1);
    }

    public function test_tamu_diarahkan_ke_login_saat_membuka_sumber_bantuan(): void
{
    $this->browse(function (Browser $browser) {
        $browser->visit('/posko')
            ->deleteCookie(config('session.cookie'))
            ->visit('/sumber-bantuan')
            ->waitForLocation('/login')
            ->assertPathIs('/login');
    });
}

    private function masukSebagaiAdmin(Browser $browser): Browser
    {
        return $browser->visit('/posko')
            ->deleteCookie(config('session.cookie'))
            ->visit('/login')
            ->type('#email', 'admin@siagabencana.test')
            ->type('#password', 'password')
            ->press('Masuk')
            ->waitForLocation('/dasbor');
    }
}