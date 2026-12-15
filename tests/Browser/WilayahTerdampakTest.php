<?php

namespace Tests\Browser;

use Database\Seeders\PetugasSeeder;
use Illuminate\Foundation\Testing\DatabaseMigrations;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\RateLimiter;
use Laravel\Dusk\Browser;
use Tests\DuskTestCase;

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
            $browser->visit('/login')
                ->type('#email', 'admin@siagabencana.test')
                ->type('#password', 'password')
                ->press('Masuk')
                ->waitForLocation('/dasbor')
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
