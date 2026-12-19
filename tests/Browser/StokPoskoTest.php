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
 * Menguji penambahan stok, penolakan barang duplikat, dan pencarian stok.
 */
class StokPoskoTest extends DuskTestCase
{
    use DatabaseMigrations;

    protected function setUp(): void
    {
        parent::setUp();

        $this->seed(PetugasSeeder::class);
    }

    private function buatBarang(string $nama): Barang
    {
        return Barang::create([
            'nama' => $nama,
            'kategori' => 'pangan',
            'satuan' => 'karung',
            'aktif' => true,
        ]);
    }

    private function masukRelawan(Browser $browser): void
    {
        $browser->visit('/posko')
            ->deleteCookie(config('session.cookie'))
            ->visit('/login')
            ->type('#email', 'relawan.bojongsoang@siagabencana.test')
            ->type('#password', 'password')
            ->press('Masuk')
            ->waitForLocation('/dasbor');
    }

    private function tambahStok(Browser $browser, Barang $barang): void
    {
        $browser->press('Tambah Barang ke Stok')
            ->waitFor('#modalTambah.show')
            ->select('#barang_id', (string) $barang->id)
            ->type('#jumlah_stok', '10')
            ->type('#batas_minimum_baru', '15')
            ->within('#modalTambah', function (Browser $modal): void {
                $modal->press('Simpan');
            });
    }

    public function test_relawan_menambahkan_barang_ke_stok(): void
    {
        $barang = $this->buatBarang('Beras Stok Dusk');

        $this->browse(function (Browser $browser) use ($barang): void {
            $this->masukRelawan($browser);
            $browser->visitRoute('stok-posko.index');
            $this->tambahStok($browser, $barang);

            $browser->waitForText('Barang berhasil ditambahkan ke daftar stok.')
                ->assertSee('Beras Stok Dusk')
                ->assertSee('Di bawah minimum');
        });
    }

    public function test_barang_duplikat_ditolak(): void
    {
        $barang = $this->buatBarang('Gula Stok Dusk');

        $this->browse(function (Browser $browser) use ($barang): void {
            $this->masukRelawan($browser);
            $browser->visitRoute('stok-posko.index');
            $this->tambahStok($browser, $barang);
            $browser->waitForText('Barang berhasil ditambahkan ke daftar stok.');

            $this->tambahStok($browser, $barang);
            $browser->waitForText('Barang ini sudah ada di daftar stok posko Anda.')
                ->assertSee('Barang ini sudah ada di daftar stok posko Anda.');
        });
    }

    public function test_relawan_mencari_stok_berdasarkan_nama(): void
    {
        $beras = $this->buatBarang('Beras Pencarian Dusk');
        $gula = $this->buatBarang('Gula Pencarian Dusk');

        $this->browse(function (Browser $browser) use ($beras, $gula): void {
            $this->masukRelawan($browser);
            $browser->visitRoute('stok-posko.index');
            $this->tambahStok($browser, $beras);
            $browser->waitForText('Barang berhasil ditambahkan ke daftar stok.');
            $this->tambahStok($browser, $gula);
            $browser->waitForText('Barang berhasil ditambahkan ke daftar stok.')
                ->visitRoute('stok-posko.index', ['q' => 'Beras Pencarian Dusk'])
                ->assertSeeIn('table', 'Beras Pencarian Dusk')
                ->assertDontSeeIn('table', 'Gula Pencarian Dusk');
        });
    }
}
