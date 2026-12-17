<?php

namespace Tests\Browser;

use Database\Seeders\PetugasSeeder;
use Illuminate\Foundation\Testing\DatabaseMigrations;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\RateLimiter;
use Laravel\Dusk\Browser;
use Tests\DuskTestCase;

/**
 * Strategi: black-box end-to-end dengan Laravel Dusk.
 *
 * Partisi input dan akses:
 * - Admin BPBD dengan kredensial valid dapat masuk.
 * - Relawan Posko dengan kredensial valid dapat masuk dan hanya melihat poskonya.
 * - Kata sandi salah ditolak dengan pesan autentikasi.
 * - Email dan kata sandi kosong ditolak sebagai field wajib.
 * - Tamu yang belum login tetap dapat membuka halaman publik, sedangkan dasbor
 *   mengarahkannya ke halaman masuk.
 *
 * Kondisi batas throttle `throttle:5,1`: percobaan ke-5 masih diproses;
 * percobaan ke-6 dalam satu menit diblokir.
 *
 * Method test dan partisi yang diwakili:
 * - test_admin_bpbd_dapat_login_dan_masuk_ke_dasbor: kredensial Admin BPBD valid.
 * - test_relawan_masuk_ke_dasbor_dan_hanya_melihat_poskonya: kredensial Relawan valid dan isolasi posko.
 * - test_admin_melihat_bagian_perlu_ditindaklanjuti_di_dasbor: akses dasbor Admin setelah login.
 * - test_kata_sandi_salah_menampilkan_pesan_error: partisi kata sandi invalid.
 * - test_email_dan_kata_sandi_kosong_menampilkan_pesan_wajib_diisi: partisi field kosong.
 * - test_percobaan_login_keenam_dalam_satu_menit_diblokir: batas throttle 5 dan blokir ke-6.
 * - test_tamu_yang_membuka_dasbor_diarahkan_ke_login: tamu tanpa login pada route petugas.
 * - test_petugas_dapat_logout_ke_posko_publik: alur sesi petugas ke halaman publik.
 * - test_tamu_dapat_membuka_akar_situs_dan_diarahkan_ke_posko: tamu tanpa login pada halaman publik.
 */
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

    public function test_email_dan_kata_sandi_kosong_menampilkan_pesan_wajib_diisi(): void
    {
        $this->browse(function (Browser $browser) {
            $this->mulaiSebagaiTamu($browser)
                ->visit('/login')
                ->script("document.querySelector('#email').form.noValidate = true;");

            $browser->press('Masuk')
                ->waitForText('Email wajib diisi.')
                ->assertPathIs('/login')
                ->assertSee('Email wajib diisi.')
                ->assertSee('Kata sandi wajib diisi.');
        });
    }

    public function test_percobaan_login_keenam_dalam_satu_menit_diblokir(): void
    {
        $this->browse(function (Browser $browser) {
            $this->mulaiSebagaiTamu($browser);

            for ($percobaan = 1; $percobaan <= 5; $percobaan++) {
                $browser->visit('/login')
                    ->type('#email', 'admin@siagabencana.test')
                    ->type('#password', 'kata-sandi-salah')
                    ->press('Masuk')
                    ->waitForText('Email atau kata sandi salah.')
                    ->assertPathIs('/login')
                    ->assertSee('Email atau kata sandi salah.');
            }

            $browser->visit('/login')
                ->type('#email', 'admin@siagabencana.test')
                ->type('#password', 'kata-sandi-salah')
                ->press('Masuk')
                ->waitForText('TOO MANY REQUESTS')
                ->assertSee('429')
                ->assertSee('TOO MANY REQUESTS');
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
