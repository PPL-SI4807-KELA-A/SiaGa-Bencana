<?php

namespace Tests\Browser;

use Database\Seeders\PetugasSeeder;
use Illuminate\Foundation\Testing\DatabaseMigrations;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\RateLimiter;
use Laravel\Dusk\Browser;
use Tests\DuskTestCase;

class LoginDanDasborTest extends DuskTestCase
{
    use DatabaseMigrations;

    protected function setUp(): void
    {
        parent::setUp();

        RateLimiter::clear(sha1('|127.0.0.1'));

        $this->buatPosko(1, 'Posko Dhafa Bojongsoang', 'Bojongsoang');
        $this->buatPosko(2, 'Posko Dhafa Dayeuhkolot', 'Dayeuhkolot');

        $this->seed(PetugasSeeder::class);
    }

    public function test_admin_bpbd_dapat_login_dan_masuk_ke_dasbor(): void
    {
        $this->browse(function (Browser $browser) {
            $this->mulaiSebagaiTamu($browser)
                ->visit('/login')
                ->type('#email', 'admin@siagabencana.test')
                ->type('#password', 'password')
                ->press('Masuk')
                ->waitForLocation('/dasbor')
                ->assertPathIs('/dasbor')
                ->assertSee('Admin BPBD');
        });
    }

    public function test_relawan_masuk_ke_dasbor_dan_hanya_melihat_poskonya(): void
    {
        $this->browse(function (Browser $browser) {
            $this->mulaiSebagaiTamu($browser)
                ->visit('/login')
                ->type('#email', 'relawan.bojongsoang@siagabencana.test')
                ->type('#password', 'password')
                ->press('Masuk')
                ->waitForLocation('/dasbor')
                ->assertPathIs('/dasbor')
                ->assertSeeIn('[data-metric="posko-saya"]', 'Posko Dhafa Bojongsoang')
                ->assertDontSee('Posko Dhafa Dayeuhkolot');
        });
    }

    public function test_admin_melihat_bagian_perlu_ditindaklanjuti_di_dasbor(): void
    {
        $this->browse(function (Browser $browser) {
            $this->mulaiSebagaiTamu($browser)
                ->visit('/login')
                ->type('#email', 'admin@siagabencana.test')
                ->type('#password', 'password')
                ->press('Masuk')
                ->waitForLocation('/dasbor')
                ->assertSee('Perlu Ditindaklanjuti');
        });
    }

    public function test_kata_sandi_salah_menampilkan_pesan_error(): void
    {
        $this->browse(function (Browser $browser) {
            $this->mulaiSebagaiTamu($browser)
                ->visit('/login')
                ->type('#email', 'admin@siagabencana.test')
                ->type('#password', 'salah')
                ->press('Masuk')
                ->waitForText('Email atau kata sandi salah.')
                ->assertPathIs('/login')
                ->assertSee('Email atau kata sandi salah.');
        });
    }

    public function test_tamu_yang_membuka_dasbor_diarahkan_ke_login(): void
    {
        $this->browse(function (Browser $browser) {
            $this->mulaiSebagaiTamu($browser)
                ->visit('/dasbor')
                ->assertPathIs('/login');
        });
    }

    public function test_petugas_dapat_logout_ke_posko_publik(): void
    {
        $this->browse(function (Browser $browser) {
            $this->mulaiSebagaiTamu($browser)
                ->visit('/login')
                ->type('#email', 'admin@siagabencana.test')
                ->type('#password', 'password')
                ->press('Masuk')
                ->waitForLocation('/dasbor')
                ->assertPathIs('/dasbor')
                ->press('Keluar')
                ->waitForLocation('/posko')
                ->assertPathIs('/posko')
                ->assertSee('Anda telah keluar.');
        });
    }

    public function test_tamu_dapat_membuka_akar_situs_dan_diarahkan_ke_posko(): void
    {
        $this->browse(function (Browser $browser) {
            $this->mulaiSebagaiTamu($browser)
                ->visit('/')
                ->assertPathIs('/posko')
                ->assertSee('Posko Pengungsian Aktif');
        });
    }

    private function buatPosko(int $id, string $nama, string $kecamatan): void
    {
        DB::table('posko')->insert([
            'id' => $id,
            'nama_posko' => $nama,
            'alamat' => 'Jl. Bojongsoang',
            'desa_kelurahan' => 'Bojongsoang',
            'kecamatan' => $kecamatan,
            'penanggung_jawab' => 'Petugas Test',
            'kapasitas' => 100,
            'jumlah_terisi' => 25,
            'status_operasional' => 'Beroperasi',
            'is_aktif' => true,
            'created_at' => now(),
            'updated_at' => now(),
        ]);
    }

    private function mulaiSebagaiTamu(Browser $browser): Browser
    {
        return $browser->visit('/posko')
            ->deleteCookie(config('session.cookie'));
    }
}
