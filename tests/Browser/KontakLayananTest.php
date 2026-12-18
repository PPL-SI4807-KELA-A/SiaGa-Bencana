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
 * Menguji Admin menambah kontak, kontak nonaktif tidak tampil
 * untuk warga, dan nomor telepon tidak valid ditolak.
 */
class KontakLayananTest extends DuskTestCase
{
    use DatabaseMigrations;

    protected function setUp(): void
    {
        parent::setUp();

        RateLimiter::clear(sha1('|127.0.0.1'));
        $this->seed(PetugasSeeder::class);
    }

    public function test_admin_menambah_kontak_lalu_tampil_di_halaman_publik(): void
    {
        $this->browse(function (Browser $browser) {
            $this->login($browser, 'admin@siagabencana.test');

            $browser->visitRoute('kontak-layanan.create')
                ->type('#nama_instansi', 'Ambulans Dusk Bojongsoang')
                ->select('#jenis_layanan', 'Ambulans')
                ->type('#nomor_telepon', '022-5951111')
                ->type('#desa_kelurahan', 'Bojongsoang')
                ->press('Simpan')
                ->waitForLocation('/admin/kontak-layanan');

            $browser->deleteCookie(config('session.cookie'))
                ->visitRoute('kontak-layanan-publik.index')
                ->assertSee('Ambulans Dusk Bojongsoang')
                ->assertSee('022-5951111');
        });
    }

    public function test_kontak_nonaktif_tidak_tampil_di_halaman_publik(): void
    {
        DB::table('kontak_layanan')->insert([
            [
                'nama_instansi' => 'Layanan Aktif Dusk',
                'jenis_layanan' => 'SAR',
                'nomor_telepon' => '022-1111111',
                'desa_kelurahan' => null,
                'aktif' => true,
                'created_at' => now(),
                'updated_at' => now(),
            ],
            [
                'nama_instansi' => 'Layanan Nonaktif Dusk',
                'jenis_layanan' => 'SAR',
                'nomor_telepon' => '022-2222222',
                'desa_kelurahan' => null,
                'aktif' => false,
                'created_at' => now(),
                'updated_at' => now(),
            ],
        ]);

        $this->browse(function (Browser $browser) {
            $browser->visitRoute('kontak-layanan-publik.index')
                ->assertSee('Layanan Aktif Dusk')
                ->assertDontSee('Layanan Nonaktif Dusk');
        });
    }

    public function test_nomor_telepon_tidak_valid_ditolak(): void
    {
        $this->browse(function (Browser $browser) {
            $this->login($browser, 'admin@siagabencana.test');

            $browser->visitRoute('kontak-layanan.create')
                ->type('#nama_instansi', 'Kontak Nomor Salah')
                ->select('#jenis_layanan', 'Ambulans')
                ->type('#nomor_telepon', 'abc-xyz')
                ->type('#desa_kelurahan', 'Bojongsoang')
                ->press('Simpan')
                ->waitForLocation('/admin/kontak-layanan/create')
                ->assertPresent('#nomor_telepon.is-invalid');
        });

        $this->assertDatabaseMissing('kontak_layanan', [
            'nama_instansi' => 'Kontak Nomor Salah',
        ]);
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