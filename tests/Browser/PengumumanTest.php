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
 * Partisi peran:
 * - Admin BPBD mengelola pengumuman dan hasilnya tampil di halaman publik.
 * - Relawan Posko tidak boleh membuka halaman kelola (403).
 *
 * Partisi status pengumuman:
 * - Tayang tampil di halaman publik, Draf tidak tampil.
 *
 * Method test:
 * - test_admin_menambah_pengumuman_tayang_lalu_tampil_di_halaman_publik: skenario berhasil.
 * - test_pengumuman_draf_tidak_tampil_di_halaman_publik: status yang tidak boleh tayang.
 * - test_relawan_posko_mendapat_403_di_halaman_kelola: hak akses.
 */
class PengumumanTest extends DuskTestCase
{
    use DatabaseMigrations;

    protected function setUp(): void
    {
        parent::setUp();

        RateLimiter::clear(sha1('|127.0.0.1'));
        $this->seed(PetugasSeeder::class);
    }

    public function test_admin_menambah_pengumuman_tayang_lalu_tampil_di_halaman_publik(): void
    {
        $this->browse(function (Browser $browser) {
            $this->login($browser, 'admin@siagabencana.test');

            $browser->visitRoute('pengumuman.create')
                ->type('#judul', 'Banjir Dusk Bojongsoang')
                ->select('#kategori', 'Peringatan')
                ->select('#status', 'Tayang')
                ->type('#isi', 'Warga diminta menjauhi bantaran sungai.')
                ->press('Simpan')
                ->waitForLocation('/admin/pengumuman')
                ->assertSee('Pengumuman berhasil ditambahkan.')
                ->assertSee('Banjir Dusk Bojongsoang');

            $browser->deleteCookie(config('session.cookie'))
                ->visit('/pengumuman')
                ->assertSee('Banjir Dusk Bojongsoang')
                ->assertSee('Peringatan');
        });
    }

    public function test_pengumuman_draf_tidak_tampil_di_halaman_publik(): void
    {
        DB::table('pengumuman')->insert([
            ['judul' => 'Pengumuman Tayang Dusk', 'isi' => 'Isi tayang.', 'kategori' => 'Bantuan', 'tanggal_tayang' => now()->toDateString(), 'status' => 'Tayang', 'created_at' => now(), 'updated_at' => now()],
            ['judul' => 'Pengumuman Draf Dusk', 'isi' => 'Isi draf.', 'kategori' => 'Bantuan', 'tanggal_tayang' => now()->toDateString(), 'status' => 'Draf', 'created_at' => now(), 'updated_at' => now()],
        ]);

        $this->browse(function (Browser $browser) {
            $browser->visit('/pengumuman')
                ->assertSee('Pengumuman Tayang Dusk')
                ->assertDontSee('Pengumuman Draf Dusk');
        });
    }

    public function test_relawan_posko_mendapat_403_di_halaman_kelola(): void
    {
        $this->browse(function (Browser $browser) {
            $this->login($browser, 'relawan.bojongsoang@siagabencana.test');

            $browser->visit('/admin/pengumuman')
                ->assertSee('Akses Ditolak');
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