<?php

namespace Tests\Browser;

use App\Models\KondisiMedis;
use App\Models\Pengungsi;
use Database\Seeders\PetugasSeeder;
use Illuminate\Foundation\Testing\DatabaseMigrations;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\RateLimiter;
use Laravel\Dusk\Browser;
use Tests\DuskTestCase;

class KondisiMedisTest extends DuskTestCase
{
    use DatabaseMigrations;

    private Pengungsi $pengungsi;

    protected function setUp(): void
    {
        parent::setUp();

        RateLimiter::clear(sha1('|127.0.0.1'));

        $this->buatPosko(1, 'Posko Amrin Bojongsoang', 'Bojongsoang');
        $this->buatPosko(2, 'Posko Amrin Dayeuhkolot', 'Dayeuhkolot');

        $this->seed(PetugasSeeder::class);

        $this->pengungsi = Pengungsi::create([
            'posko_id' => 1,
            'nama' => 'Hendra Gunawan',
            'jenis_kelamin' => 'Laki-laki',
            'kelompok_usia' => 'Dewasa',
            'alamat_asal' => 'Kp. Cijagra RT 03/RW 07, Citeureup',
            'status' => 'Aktif',
        ]);

        KondisiMedis::create([
            'pengungsi_id' => $this->pengungsi->id,
            'tanggal_periksa' => now()->subDay()->toDateString(),
            'keluhan' => 'Sesak napas sejak malam',
            'tingkat_kondisi' => 'Berat',
            'tindakan' => 'Dipantau tiap jam oleh tenaga medis',
        ]);
    }

    public function test_relawan_melihat_penanda_berat_pada_daftar_pengungsi(): void
    {
        $this->browse(function (Browser $browser) {
            $this->masukSebagai($browser, 'relawan.bojongsoang@siagabencana.test')
                ->visit('/relawan/pengungsi')
                ->assertSee('Hendra Gunawan')
                ->assertSee('1 orang dengan kondisi medis berat');
        });
    }

    public function test_relawan_menambah_catatan_pemeriksaan(): void
    {
        $this->browse(function (Browser $browser) {
            $this->masukSebagai($browser, 'relawan.bojongsoang@siagabencana.test')
                ->visit('/relawan/pengungsi/'.$this->pengungsi->id.'/kondisi-medis')
                ->assertSee('Sesak napas sejak malam')
                ->click('#btnTambahCatatan')
                ->waitFor('#modalKondisi.show')
                ->pause(500)
                ->type('#keluhan', 'Demam tinggi sejak semalam')
                ->click('label[for="tingkat_Sedang"]')
                ->type('#tindakan', 'Diberi obat penurun panas')
                ->press('Simpan Catatan')
                ->waitForText('Catatan pemeriksaan berhasil ditambahkan.')
                ->assertSee('Demam tinggi sejak semalam');
        });
    }

    public function test_admin_hanya_dapat_melihat_catatan(): void
    {
        $this->browse(function (Browser $browser) {
            $this->masukSebagai($browser, 'admin@siagabencana.test')
                ->visit('/relawan/pengungsi/'.$this->pengungsi->id.'/kondisi-medis')
                ->assertSee('Sesak napas sejak malam')
                ->assertMissing('#btnTambahCatatan');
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
            'jumlah_terisi' => 0,
            'status_operasional' => 'Beroperasi',
            'is_aktif' => true,
            'created_at' => now(),
            'updated_at' => now(),
        ]);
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
