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
 * - Relawan pada poskonya sendiri boleh melakukan CRUD.
 * - Relawan dari posko lain tidak boleh melihat atau mengubah data (404).
 * - Admin BPBD hanya dapat melihat data tanpa aksi tambah, ubah, atau hapus.
 *
 * Partisi input jumlah: valid [1..10000], invalid <1, dan invalid >10000.
 * Nama fasilitas harus unik di dalam posko yang sama.
 * Kondisi batas jumlah: 0, 1, 10000, dan 10001.
 *
 * Method test dan partisi yang diwakili:
 * - test_relawan_dapat_melihat_kolom_terakhir_diubah: relawan posko sendiri.
 * - test_relawan_menambah_fasilitas_dengan_jumlah_batas_bawah_1: batas valid bawah.
 * - test_relawan_menambah_fasilitas_dengan_jumlah_batas_atas_10000: batas valid atas.
 * - test_jumlah_0_dan_10001_ditolak_dengan_pesan_validasi: batas invalid bawah dan atas.
 * - test_nama_fasilitas_ganda_di_posko_yang_sama_ditolak: keunikan dalam satu posko.
 * - test_relawan_posko_lain_tidak_melihat_dan_tidak_bisa_mengubah_fasilitas: isolasi antarposko.
 * - test_admin_hanya_melihat_tanpa_tombol_tambah_ubah_hapus: partisi Admin BPBD.
 */
class FasilitasPoskoTest extends DuskTestCase
{
    use DatabaseMigrations;

    protected function setUp(): void
    {
        parent::setUp();

        RateLimiter::clear(sha1('|127.0.0.1'));
        $this->buatPosko(1, 'Posko Dhafa Bojongsoang', 'Bojongsoang');
        $this->buatPosko(2, 'Posko Dhafa Dayeuhkolot', 'Dayeuhkolot');
        $this->seed(PetugasSeeder::class);

        DB::table('fasilitas_posko')->insert([
            'posko_id' => 1,
            'jenis_fasilitas' => 'Tenda Dusk',
            'jumlah' => 3,
            'kondisi' => 'Baik',
            'keterangan' => null,
            'dicatat_oleh' => null,
            'created_at' => now(),
            'updated_at' => now(),
        ]);
    }

    public function test_relawan_dapat_melihat_kolom_terakhir_diubah(): void
    {
        $this->browse(function (Browser $browser) {
            $this->login($browser, 'relawan.bojongsoang@siagabencana.test');

            $browser
                ->visitRoute('fasilitas-posko.index')
                ->assertSee('Terakhir Diubah')
                ->assertSee('Tenda Dusk');
        });
    }

    public function test_relawan_menambah_fasilitas_dengan_jumlah_batas_bawah_1(): void
    {
        $this->browse(function (Browser $browser) {
            $this->login($browser, 'relawan.bojongsoang@siagabencana.test');

            $browser->visitRoute('fasilitas-posko.create')
                ->type('#jenis_fasilitas', 'Kotak P3K Batas Bawah')
                ->type('#jumlah', '1')
                ->select('#kondisi', 'Baik')
                ->press('Simpan')
                ->waitForLocation('/relawan/fasilitas-posko')
                ->assertSee('Fasilitas posko berhasil ditambahkan.')
                ->assertSee('Kotak P3K Batas Bawah')
                ->assertSeeIn('table', '1');
        });
    }

    public function test_relawan_menambah_fasilitas_dengan_jumlah_batas_atas_10000(): void
    {
        $this->browse(function (Browser $browser) {
            $this->login($browser, 'relawan.bojongsoang@siagabencana.test');

            $browser->visitRoute('fasilitas-posko.create')
                ->type('#jenis_fasilitas', 'Selimut Batas Atas')
                ->type('#jumlah', '10000')
                ->select('#kondisi', 'Baik')
                ->press('Simpan')
                ->waitForLocation('/relawan/fasilitas-posko')
                ->assertSee('Fasilitas posko berhasil ditambahkan.')
                ->assertSee('Selimut Batas Atas')
                ->assertSeeIn('table', '10000');
        });
    }

    public function test_jumlah_0_dan_10001_ditolak_dengan_pesan_validasi(): void
    {
        $this->browse(function (Browser $browser) {
            $this->login($browser, 'relawan.bojongsoang@siagabencana.test');

            foreach ([
                0 => 'Jumlah harus lebih dari nol.',
                10001 => 'Jumlah maksimal 10000.',
            ] as $jumlah => $pesan) {
                $browser->visitRoute('fasilitas-posko.create')
                    ->script("document.querySelector('#jumlah').form.noValidate = true;");

                $browser->type('#jenis_fasilitas', 'Fasilitas Invalid '.$jumlah)
                    ->type('#jumlah', (string) $jumlah)
                    ->select('#kondisi', 'Baik')
                    ->press('Simpan')
                    ->waitForText($pesan)
                    ->assertSee($pesan);
            }
        });
    }

    public function test_nama_fasilitas_ganda_di_posko_yang_sama_ditolak(): void
    {
        $this->browse(function (Browser $browser) {
            $this->login($browser, 'relawan.bojongsoang@siagabencana.test');

            $browser->visitRoute('fasilitas-posko.create')
                ->type('#jenis_fasilitas', 'Tenda Dusk')
                ->type('#jumlah', '2')
                ->select('#kondisi', 'Baik')
                ->press('Simpan')
                ->waitForText('Jenis fasilitas ini sudah tercatat di posko Anda.')
                ->assertSee('Jenis fasilitas ini sudah tercatat di posko Anda.');
        });
    }

    public function test_relawan_posko_lain_tidak_melihat_dan_tidak_bisa_mengubah_fasilitas(): void
    {
        $fasilitasPoskoSatu = DB::table('fasilitas_posko')
            ->where('posko_id', 1)
            ->where('jenis_fasilitas', 'Tenda Dusk')
            ->value('id');

        $this->browse(function (Browser $browser) use ($fasilitasPoskoSatu) {
            $this->login($browser, 'relawan.dayeuhkolot@siagabencana.test');

            $browser->visitRoute('fasilitas-posko.index')
                ->assertDontSee('Tenda Dusk')
                ->visit('/relawan/fasilitas-posko/'.$fasilitasPoskoSatu.'/edit')
                ->assertSee('404');
        });
    }

    public function test_admin_hanya_melihat_tanpa_tombol_tambah_ubah_hapus(): void
    {
        $this->browse(function (Browser $browser) {
            $this->login($browser, 'admin@siagabencana.test');

            $browser->visitRoute('fasilitas-posko.index')
                ->assertSee('Tenda Dusk')
                ->assertSee('Posko Dhafa Bojongsoang')
                ->assertDontSee('Tambah Fasilitas')
                ->assertDontSee('Ubah')
                ->assertDontSee('Hapus');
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
