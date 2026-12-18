<?php

namespace Tests\Browser;

use App\Models\KontakDarurat;
use App\Models\Pengungsi;
use Database\Seeders\PetugasSeeder;
use Illuminate\Foundation\Testing\DatabaseMigrations;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\RateLimiter;
use Laravel\Dusk\Browser;
use Tests\DuskTestCase;

class KontakDaruratTest extends DuskTestCase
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

        KontakDarurat::create([
            'pengungsi_id' => $this->pengungsi->id,
            'nama_kontak' => 'Sari Gunawan',
            'hubungan' => 'Istri',
            'no_telepon' => '081200002222',
        ]);
    }

    public function test_relawan_menambah_kontak_darurat(): void
    {
        $this->browse(function (Browser $browser) {
            $this->masukSebagai($browser, 'relawan.bojongsoang@siagabencana.test')
                ->visit('/relawan/pengungsi/'.$this->pengungsi->id.'/kontak-darurat')
                ->click('#btnTambahKontak')
                ->waitFor('#modalKontak.show')
                ->pause(500)
                ->type('#nama_kontak', 'Dina Gunawan')
                ->type('#hubungan', 'Saudara')
                ->type('#no_telepon', '081200003333')
                ->press('Simpan Kontak')
                ->waitForText('Kontak darurat berhasil ditambahkan.');
        });
    }

    public function test_nomor_telepon_tidak_valid_menampilkan_pesan(): void
    {
        $this->browse(function (Browser $browser) {
            $this->masukSebagai($browser, 'relawan.bojongsoang@siagabencana.test')
                ->visit('/relawan/pengungsi/'.$this->pengungsi->id.'/kontak-darurat')
                ->click('#btnTambahKontak')
                ->waitFor('#modalKontak.show')
                ->pause(500)
                ->type('#nama_kontak', 'Dina Gunawan')
                ->type('#hubungan', 'Saudara')
                ->type('#no_telepon', '12345')
                ->press('Simpan Kontak')
                ->waitForText('Nomor telepon harus 10 sampai 13 digit angka.');
        });
    }

    public function test_admin_hanya_dapat_melihat_kontak_darurat(): void
    {
        $this->browse(function (Browser $browser) {
            $this->masukSebagai($browser, 'admin@siagabencana.test')
                ->visit('/relawan/pengungsi/'.$this->pengungsi->id.'/kontak-darurat')
                ->assertSee('Sari Gunawan')
                ->assertMissing('#btnTambahKontak');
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
