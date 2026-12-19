<?php

namespace Tests\Browser;

use App\Models\KategoriBencana;
use Database\Seeders\PetugasSeeder;
use Illuminate\Foundation\Testing\DatabaseMigrations;
use Illuminate\Support\Facades\RateLimiter;
use Laravel\Dusk\Browser;
use Tests\DuskTestCase;

/**
 * Strategi: black-box end-to-end dengan Laravel Dusk.
 *
 * Partisi input: nama kategori bencana yang valid dan unik diterima; nama yang
 * sudah ada ditolak dengan pesan validasi.
 * Partisi hak akses: hanya Admin BPBD yang dapat mengelola kategori bencana;
 * relawan posko mendapat 403 dan tamu diarahkan ke halaman login.
 *
 * Method test dan partisi yang diwakili:
 * - test_admin_dapat_menambahkan_kategori_bencana: input valid oleh Admin BPBD.
 * - test_nama_kategori_duplikat_ditolak: nama kategori duplikat.
 * - test_relawan_ditolak_dan_tamu_diarahkan_ke_login: hak akses; relawan 403 dan tamu diarahkan ke login.
 */
class KategoriBencanaTest extends DuskTestCase
{
    use DatabaseMigrations;

    protected function setUp(): void
    {
        parent::setUp();

        RateLimiter::clear(sha1('|127.0.0.1'));
        $this->seed(PetugasSeeder::class);
    }

    public function test_admin_dapat_menambahkan_kategori_bencana(): void
    {
        $this->browse(function (Browser $browser): void {
            $this->masukSebagai($browser, 'admin@siagabencana.test');

            $browser->visitRoute('kategori-bencana.index')
                ->clickLink('+ Tambah Kategori')
                ->type('nama', 'Banjir Bandang')
                ->type('keterangan', 'Luapan air sungai secara tiba-tiba')
                ->press('Simpan')
                ->waitForLocation('/kategori-bencana')
                ->assertSee('Kategori bencana berhasil ditambahkan.')
                ->assertSeeIn('table', 'Banjir Bandang');
        });

        $this->assertDatabaseHas('kategori_bencana', [
            'nama' => 'Banjir Bandang',
            'keterangan' => 'Luapan air sungai secara tiba-tiba',
            'aktif' => true,
        ]);
    }

    public function test_nama_kategori_duplikat_ditolak(): void
    {
        KategoriBencana::create([
            'nama' => 'Banjir',
            'aktif' => true,
        ]);

        $this->browse(function (Browser $browser): void {
            $this->masukSebagai($browser, 'admin@siagabencana.test');

            $browser->visitRoute('kategori-bencana.create')
                ->type('nama', 'Banjir')
                ->press('Simpan')
                ->waitForText('Nama kategori sudah ada.')
                ->assertSee('Nama kategori sudah ada.');
        });

        $this->assertDatabaseCount('kategori_bencana', 1);
    }

    public function test_relawan_ditolak_dan_tamu_diarahkan_ke_login(): void
    {
        $this->browse(function (Browser $browser): void {
            $this->masukSebagai($browser, 'relawan.bojongsoang@siagabencana.test');
            $browser->visitRoute('kategori-bencana.index')
                ->assertSee('403 - Akses Ditolak');

            $browser->visit('/posko')
                ->deleteCookie(config('session.cookie'))
                ->visitRoute('kategori-bencana.index')
                ->waitForLocation('/login')
                ->assertPathIs('/login');
        });
    }

    private function masukSebagai(Browser $browser, string $email): Browser
    {
        return $browser->visit('/posko')
            ->deleteCookie(config('session.cookie'))
            ->visit('/login')
            ->type('#email', $email)
            ->type('#password', 'password')
            ->press('Masuk')
            ->waitForLocation('/dasbor');
    }
}
