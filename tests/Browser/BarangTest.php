<?php

namespace Tests\Browser;

use App\Models\Barang;
use Database\Seeders\PetugasSeeder;
use Illuminate\Foundation\Testing\DatabaseMigrations;
use Laravel\Dusk\Browser;
use Tests\DuskTestCase;

/**
 * Strategi: black-box end-to-end dengan Laravel Dusk.
 *
 * Partisi input: nama, kategori, dan satuan valid diterima; nama yang sama
 * dalam kategori yang sama ditolak.
 * Partisi hak akses: hanya Admin BPBD yang dapat mengelola data barang;
 * relawan posko mendapat 403 dan tamu diarahkan ke halaman login.
 *
 * Method test dan partisi yang diwakili:
 * - test_admin_dapat_menambahkan_barang: pengajuan barang valid oleh Admin BPBD.
 * - test_nama_barang_duplikat_ditolak: nama duplikat dalam kategori yang sama.
 * - test_relawan_ditolak_dan_tamu_diarahkan_ke_login: hak akses; relawan 403 dan tamu diarahkan ke login.
 */
class BarangTest extends DuskTestCase
{
    use DatabaseMigrations;

    protected function setUp(): void
    {
        parent::setUp();

        $this->seed(PetugasSeeder::class);
    }

    public function test_admin_dapat_menambahkan_barang(): void
    {
        $this->browse(function (Browser $browser): void {
            $this->login($browser, 'admin@siagabencana.test');

            $browser->visitRoute('barang.index')
                ->clickLink('Tambah Barang')
                ->type('#nama', 'Beras Dusk')
                ->select('#kategori', 'pangan')
                ->type('#satuan', 'kg')
                ->press('Simpan')
                ->waitForLocation('/admin/barang')
                ->assertSee('Data barang berhasil ditambahkan.')
                ->assertSeeIn('table', 'Beras Dusk');
        });
    }

    public function test_nama_barang_duplikat_ditolak(): void
    {
        Barang::create([
            'nama' => 'Gula Dusk',
            'kategori' => 'pangan',
            'satuan' => 'kg',
            'aktif' => true,
        ]);

        $this->browse(function (Browser $browser): void {
            $this->login($browser, 'admin@siagabencana.test');

            $browser->visitRoute('barang.create')
                ->type('#nama', 'Gula Dusk')
                ->select('#kategori', 'pangan')
                ->type('#satuan', 'kg')
                ->press('Simpan')
                ->waitForText('Nama barang sudah digunakan dalam kategori ini.')
                ->assertSee('Nama barang sudah digunakan dalam kategori ini.');
        });
    }

    public function test_relawan_ditolak_dan_tamu_diarahkan_ke_login(): void
    {
        $this->browse(function (Browser $browser): void {
            $this->login($browser, 'relawan.bojongsoang@siagabencana.test');
            $browser->visitRoute('barang.index')
                ->assertSee('403 - Akses Ditolak');

            $browser->visit('/posko')
                ->deleteCookie(config('session.cookie'))
                ->visitRoute('barang.index')
                ->waitForLocation('/login')
                ->assertPathIs('/login');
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