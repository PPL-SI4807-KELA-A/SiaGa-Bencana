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
 * Partisi peran: Admin BPBD boleh mengelola wilayah terdampak; Relawan Posko
 * ditolak dengan 403.
 * Partisi input: desa yang sesuai dengan kecamatan valid; pasangan desa dan
 * tanggal kejadian yang sama tidak valid.
 * Kondisi batas jumlah_kk_terdampak: 0, 1, 100000, dan 100001.
 * Kondisi batas tanggal_kejadian: hari ini valid dan besok tidak valid.
 *
 * Method test dan partisi yang diwakili:
 * - test_admin_dayeuhkolot_tidak_melihat_desa_bojongsoang: filter desa per kecamatan dan reset pilihan.
 * - test_admin_menyimpan_wilayah_dengan_jumlah_kk_batas_bawah_1: batas valid bawah dan tanggal hari ini.
 * - test_admin_menyimpan_wilayah_dengan_jumlah_kk_batas_atas_100000: batas valid atas.
 * - test_jumlah_kk_0_dan_100001_ditolak_dengan_pesan_validasi: batas invalid bawah dan atas.
 * - test_tanggal_kejadian_besok_ditolak: batas tanggal hari berikutnya.
 * - test_desa_dan_tanggal_yang_sama_ditolak: kombinasi unik desa dan tanggal.
 * - test_relawan_membuka_halaman_wilayah_terdampak_mendapat_403: partisi Relawan Posko.
 */
class WilayahTerdampakTest extends DuskTestCase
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

    public function test_admin_dayeuhkolot_tidak_melihat_desa_bojongsoang(): void
    {
        $this->browse(function (Browser $browser) {
            $this->login($browser, 'admin@siagabencana.test');

            $browser
                ->visitRoute('wilayah-terdampak.create')
                ->select('kecamatan', 'Bojongsoang')
                ->assertScript('return document.querySelector("#desa_kelurahan optgroup[data-kecamatan=\\"Dayeuhkolot\\"]").hidden && document.querySelector("#desa_kelurahan optgroup[data-kecamatan=\\"Dayeuhkolot\\"]").disabled && !document.querySelector("#desa_kelurahan optgroup[data-kecamatan=\\"Bojongsoang\\"]").hidden && !document.querySelector("#desa_kelurahan optgroup[data-kecamatan=\\"Bojongsoang\\"]").disabled;')
                ->select('kecamatan', 'Dayeuhkolot')
                ->assertScript('return document.querySelector("#desa_kelurahan optgroup[data-kecamatan=\\"Bojongsoang\\"]").hidden && document.querySelector("#desa_kelurahan optgroup[data-kecamatan=\\"Bojongsoang\\"]").disabled && !document.querySelector("#desa_kelurahan optgroup[data-kecamatan=\\"Dayeuhkolot\\"]").hidden && !document.querySelector("#desa_kelurahan optgroup[data-kecamatan=\\"Dayeuhkolot\\"]").disabled;')
                ->select('desa_kelurahan', 'Citeureup')
                ->select('kecamatan', 'Bojongsoang')
                ->assertScript('return document.querySelector("#desa_kelurahan").value === "";');
        });
    }

    public function test_admin_menyimpan_wilayah_dengan_jumlah_kk_batas_bawah_1(): void
    {
        $this->browse(function (Browser $browser) {
            $this->login($browser, 'admin@siagabencana.test');

            $browser->visitRoute('wilayah-terdampak.create');
            $this->isiForm($browser, 1, now()->toDateString());

            $browser->press('Simpan')
                ->waitForLocation('/admin/wilayah-terdampak')
                ->assertSee('Data wilayah terdampak berhasil ditambahkan.')
                ->assertSee('Bojongsoang')
                ->assertSeeIn('table', '1');
        });
    }

    public function test_admin_menyimpan_wilayah_dengan_jumlah_kk_batas_atas_100000(): void
    {
        $this->browse(function (Browser $browser) {
            $this->login($browser, 'admin@siagabencana.test');

            $browser->visitRoute('wilayah-terdampak.create');
            $this->isiForm($browser, 100000, now()->toDateString());

            $browser->press('Simpan')
                ->waitForLocation('/admin/wilayah-terdampak')
                ->assertSee('Data wilayah terdampak berhasil ditambahkan.')
                ->assertSee('100.000');
        });
    }

    public function test_jumlah_kk_0_dan_100001_ditolak_dengan_pesan_validasi(): void
    {
        $this->browse(function (Browser $browser) {
            $this->login($browser, 'admin@siagabencana.test');

            foreach ([
                0 => 'Jumlah KK terdampak minimal 1.',
                100001 => 'Jumlah KK terdampak maksimal 100000.',
            ] as $jumlah => $pesan) {
                $browser->visitRoute('wilayah-terdampak.create')
                    ->script("document.querySelector('#jumlah_kk_terdampak').form.noValidate = true;");

                $this->isiForm($browser, $jumlah, now()->toDateString());

                $browser->press('Simpan')
                    ->waitForText($pesan)
                    ->assertSee($pesan);
            }
        });
    }

    public function test_tanggal_kejadian_besok_ditolak(): void
    {
        $this->browse(function (Browser $browser) {
            $this->login($browser, 'admin@siagabencana.test');

            $browser->visitRoute('wilayah-terdampak.create')
                ->script("document.querySelector('#tanggal_kejadian').form.noValidate = true;");

            $this->isiForm($browser, 10, now()->addDay()->toDateString());

            $browser->press('Simpan')
                ->waitForText('Tanggal kejadian tidak boleh melewati hari ini.')
                ->assertSee('Tanggal kejadian tidak boleh melewati hari ini.');
        });
    }

    public function test_desa_dan_tanggal_yang_sama_ditolak(): void
    {
        $tanggal = now()->toDateString();
        DB::table('wilayah_terdampak')->insert([
            'kecamatan' => 'Bojongsoang',
            'desa_kelurahan' => 'Bojongsoang',
            'tanggal_kejadian' => $tanggal,
            'jumlah_kk_terdampak' => 5,
            'status_penanganan' => 'Siaga',
            'keterangan' => null,
            'created_at' => now(),
            'updated_at' => now(),
        ]);

        $this->browse(function (Browser $browser) use ($tanggal) {
            $this->login($browser, 'admin@siagabencana.test');
            $browser->visitRoute('wilayah-terdampak.create');
            $this->isiForm($browser, 10, $tanggal);

            $browser->press('Simpan')
                ->waitForText('Desa/kelurahan ini sudah tercatat untuk tanggal kejadian yang sama.')
                ->assertSee('Desa/kelurahan ini sudah tercatat untuk tanggal kejadian yang sama.');
        });
    }

    public function test_relawan_membuka_halaman_wilayah_terdampak_mendapat_403(): void
    {
        $this->browse(function (Browser $browser) {
            $this->login($browser, 'relawan.bojongsoang@siagabencana.test');

            $browser->visitRoute('wilayah-terdampak.index')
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

    private function isiForm(Browser $browser, int $jumlah, string $tanggal): void
    {
        $browser->select('kecamatan', 'Bojongsoang')
            ->select('desa_kelurahan', 'Bojongsoang');

        $browser->script(sprintf(
            "const input = document.querySelector('#tanggal_kejadian'); input.value = '%s'; input.dispatchEvent(new Event('input', { bubbles: true })); input.dispatchEvent(new Event('change', { bubbles: true }));",
            $tanggal,
        ));

        $browser
            ->type('#jumlah_kk_terdampak', (string) $jumlah)
            ->select('status_penanganan', 'Siaga');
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
}
