<?php

namespace Tests\Browser;

use Database\Seeders\PetugasSeeder;
use Illuminate\Foundation\Testing\DatabaseMigrations;
use Laravel\Dusk\Browser;
use Tests\DuskTestCase;

/**
 * Strategi: black-box end-to-end dengan Laravel Dusk.
 *
 * Partisi input: jenis kebutuhan, perkiraan jumlah, lokasi, dan nomor kontak valid
 * diterima; nomor kontak dengan format salah ditolak.
 * Partisi hak akses: halaman daftar permintaan hanya untuk petugas (Admin BPBD dan
 * Relawan Posko); tamu diarahkan ke login dan admin dapat membuka daftar.
 *
 * Method test dan partisi yang diwakili:
 * - test_warga_dapat_mengajukan_permintaan_mendesak: pengajuan valid oleh warga tanpa login.
 * - test_nomor_kontak_tidak_valid_ditolak: format nomor kontak salah.
 * - test_tamu_diarahkan_ke_login_dan_admin_dapat_melihat_daftar: hak akses; tamu diarahkan ke login, admin dapat membuka daftar.
 */
class PermintaanMendesakTest extends DuskTestCase
{
    use DatabaseMigrations;

    protected function setUp(): void
    {
        parent::setUp();

        $this->seed(PetugasSeeder::class);
    }

    public function test_warga_dapat_mengajukan_permintaan_mendesak(): void
    {
        $this->browse(function (Browser $browser): void {
            $browser->visit('/posko')
                ->deleteCookie(config('session.cookie'))
                ->visitRoute('permintaan-mendesak.create')
                ->type('#jenis_kebutuhan', 'Air bersih')
                ->type('#perkiraan_jumlah', '20')
                ->type('#lokasi', 'Kampung Bojongsoang')
                ->type('#nomor_kontak', '+628123456789')
                ->press('Ajukan Permintaan')
                ->waitForText('Permintaan berhasil diajukan.')
                ->assertSee('Permintaan berhasil diajukan.')
                ->assertSee('PMD-')
                ->assertSee('Diajukan');
        });
    }

    public function test_nomor_kontak_tidak_valid_ditolak(): void
    {
        $this->browse(function (Browser $browser): void {
            $browser->visit('/posko')
                ->deleteCookie(config('session.cookie'))
                ->visitRoute('permintaan-mendesak.create')
                ->script("document.querySelector('#nomor_kontak').form.noValidate = true;");

            $browser->type('#jenis_kebutuhan', 'Air bersih')
                ->type('#perkiraan_jumlah', '20')
                ->type('#lokasi', 'Kampung Bojongsoang')
                ->type('#nomor_kontak', '0812-3456-7890')
                ->press('Ajukan Permintaan')
                ->waitForText('Nomor kontak harus berisi 8 sampai 15 digit, dengan tanda + opsional di depan.')
                ->assertSee('Nomor kontak harus berisi 8 sampai 15 digit, dengan tanda + opsional di depan.');
        });
    }

    public function test_tamu_diarahkan_ke_login_dan_admin_dapat_melihat_daftar(): void
    {
        $this->browse(function (Browser $browser): void {
            $browser->visit('/posko')
                ->deleteCookie(config('session.cookie'))
                ->visit('/admin/permintaan-mendesak')
                ->waitForLocation('/login')
                ->assertPathIs('/login');

            $this->login($browser, 'admin@siagabencana.test');
            $browser->visit('/admin/permintaan-mendesak')
                ->assertPathIs('/admin/permintaan-mendesak')
                ->assertDontSee('403');
        });
    }

    private function login(Browser $browser, string $email): void
    {
        $browser->visit('/posko')
            ->deleteCookie(config('session.cookie'))
            ->visit('/login')
            ->type('#email', $email)
            ->type('#password', 'password')
            ->press('Masuk')
            ->waitForLocation('/dasbor');
    }
}