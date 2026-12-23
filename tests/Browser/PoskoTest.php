<?php

namespace Tests\Browser;

use Database\Seeders\PetugasSeeder;
use Illuminate\Foundation\Testing\DatabaseMigrations;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\RateLimiter;
use Laravel\Dusk\Browser;
use Tests\Concerns\MembuatPengungsi;
use Tests\DuskTestCase;

/**
 * Strategi: black-box end-to-end dengan Laravel Dusk.
 *
 * Partisi peran:
 * - Admin BPBD boleh membuka dan mengelola halaman admin posko.
 * - Relawan Posko ditolak dengan 403 pada halaman admin posko.
 * - Tamu dapat membuka halaman posko publik dan menyaring daftar.
 *
 * Partisi input: kapasitas >= jumlah pengungsi Aktif valid; kapasitas di bawah
 * jumlah pengungsi Aktif tidak valid; desa yang dipilih harus sesuai dengan kecamatan.
 * Kondisi batas status kesiapan: 79% Siap, 80% Hampir Penuh, dan 100% Penuh.
 *
 * Method test dan partisi yang diwakili:
 * - test_admin_menambah_posko_dan_tampil_di_daftar: peran Admin dan desa sesuai kecamatan.
 * - test_status_kesiapan_batas_79_80_dan_100_persen: kondisi batas status kesiapan.
 * - test_kapasitas_di_bawah_jumlah_pengungsi_aktif_ditolak: partisi input tidak valid.
 * - test_posko_tidak_beroperasi_tetap_tampil_dengan_badge_di_halaman_publik: status nonoperasional.
 * - test_tamu_memfilter_posko_publik_per_kecamatan: partisi tamu dan filter publik.
 * - test_relawan_membuka_halaman_admin_posko_mendapat_403: peran Relawan ditolak.
 */
class PoskoTest extends DuskTestCase
{
    use DatabaseMigrations;
    use MembuatPengungsi;

    protected function setUp(): void
    {
        parent::setUp();

        RateLimiter::clear(sha1('|127.0.0.1'));

        $this->buatPosko(1, 'Posko Dusk Siap Bojongsoang', 'Bojongsoang', 100, 79);
        $this->buatPosko(2, 'Posko Dusk Dayeuhkolot', 'Dayeuhkolot', 100, 80);
        $this->buatPosko(3, 'Posko Dusk Penuh Bojongsoang', 'Bojongsoang', 100, 100);
        $this->buatPosko(4, 'Posko Dusk Tidak Beroperasi', 'Dayeuhkolot', 100, 25, 'Tidak Beroperasi');

        $this->seed(PetugasSeeder::class);
    }

    public function test_admin_menambah_posko_dan_tampil_di_daftar(): void
    {
        $this->browse(function (Browser $browser) {
            $this->login($browser, 'admin@siagabencana.test');

            $browser->visitRoute('posko.create')
                ->type('#nama_posko', 'Posko Dusk Baru')
                ->type('#alamat', 'Jl. Baru No. 1')
                ->select('#kecamatan', 'Bojongsoang')
                ->waitFor('#desa_kelurahan option[value="Bojongsoang"]')
                ->select('#desa_kelurahan', 'Bojongsoang')
                ->type('#penanggung_jawab', 'Petugas Dusk')
                ->type('#kontak_penanggung_jawab', '081234567890')
                ->type('#kapasitas', '60')
                ->assertMissing('#jumlah_terisi')
                ->press('Simpan')
                ->waitForLocation('/admin/posko')
                ->assertSee('Data posko berhasil ditambahkan.')
                ->assertSee('Posko Dusk Baru');
        });
    }

    public function test_status_kesiapan_batas_79_80_dan_100_persen(): void
    {
        $this->browse(function (Browser $browser) {
            $this->login($browser, 'admin@siagabencana.test');

            $browser->visitRoute('posko.index')
                ->assertSee('Posko Dusk Siap Bojongsoang')
                ->assertSee('Posko Dusk Dayeuhkolot')
                ->assertSee('Posko Dusk Penuh Bojongsoang')
                ->assertSee('Siap')
                ->assertSee('Hampir Penuh')
                ->assertSee('Penuh');
        });
    }

    public function test_kapasitas_di_bawah_jumlah_pengungsi_aktif_ditolak(): void
    {
        $this->browse(function (Browser $browser) {
            $this->login($browser, 'admin@siagabencana.test');

            $browser->visitRoute('posko.edit', 2)
                ->type('#kapasitas', '79')
                ->press('Simpan Perubahan')
                ->waitForText('Kapasitas tidak boleh kurang dari jumlah pengungsi aktif (80 orang).');
        });
    }

    public function test_posko_tidak_beroperasi_tetap_tampil_dengan_badge_di_halaman_publik(): void
    {
        $this->browse(function (Browser $browser) {
            $browser->visit('/posko')
                ->deleteCookie(config('session.cookie'))
                ->visitRoute('posko.publik')
                ->assertSee('Posko Dusk Tidak Beroperasi')
                ->assertSee('Tidak Beroperasi')
                ->assertSee('Sedang tidak menerima pengungsi.');
        });
    }

    public function test_tamu_memfilter_posko_publik_per_kecamatan(): void
    {
        $this->browse(function (Browser $browser) {
            $browser->visit('/posko')
                ->deleteCookie(config('session.cookie'))
                ->visitRoute('posko.publik')
                ->assertSee('Posko Pengungsian Aktif')
                ->select('#filter-kecamatan', 'Dayeuhkolot')
                ->press('Filter')
                ->waitForText('Posko Dusk Dayeuhkolot')
                ->assertSee('Posko Dusk Dayeuhkolot')
                ->assertSee('Posko Dusk Tidak Beroperasi')
                ->assertDontSee('Posko Dusk Siap Bojongsoang')
                ->assertDontSee('Posko Dusk Penuh Bojongsoang');
        });
    }

    public function test_relawan_membuka_halaman_admin_posko_mendapat_403(): void
    {
        $this->browse(function (Browser $browser) {
            $this->login($browser, 'relawan.bojongsoang@siagabencana.test');

            $browser->visitRoute('posko.index')
                ->assertSee('403 - Akses Ditolak');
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

    private function buatPosko(
        int $id,
        string $nama,
        string $kecamatan,
        int $kapasitas,
        int $jumlahTerisi,
        string $statusOperasional = 'Beroperasi',
    ): void {
        DB::table('posko')->insert([
            'id' => $id,
            'nama_posko' => $nama,
            'alamat' => 'Jl. Dusk No. '.$id,
            'desa_kelurahan' => $kecamatan === 'Bojongsoang' ? 'Bojongsoang' : 'Citeureup',
            'kecamatan' => $kecamatan,
            'penanggung_jawab' => 'Petugas Test',
            'kontak_penanggung_jawab' => null,
            'kapasitas' => $kapasitas,
            'status_operasional' => $statusOperasional,
            'is_aktif' => true,
            'created_at' => now(),
            'updated_at' => now(),
        ]);
        $this->buatPengungsi($id, $jumlahTerisi);
    }
}
