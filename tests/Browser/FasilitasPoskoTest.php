<?php

namespace Tests\Browser;

use Database\Seeders\PetugasSeeder;
use Illuminate\Foundation\Testing\DatabaseMigrations;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\RateLimiter;
use Laravel\Dusk\Browser;
use Tests\DuskTestCase;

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
            $browser->visit('/posko')
                ->deleteCookie(config('session.cookie'))
                ->visit('/login')
                ->type('#email', 'relawan.bojongsoang@siagabencana.test')
                ->type('#password', 'password')
                ->press('Masuk')
                ->waitForLocation('/dasbor')
                ->visitRoute('fasilitas-posko.index')
                ->assertSee('Terakhir Diubah')
                ->assertSee('Tenda Dusk');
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
            'jumlah_terisi' => 25,
            'status_operasional' => 'Beroperasi',
            'is_aktif' => true,
            'created_at' => now(),
            'updated_at' => now(),
        ]);
    }
}
