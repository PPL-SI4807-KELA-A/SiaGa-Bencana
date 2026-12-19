<?php

namespace Tests\Browser;

use App\Models\KategoriBencana;
use App\Models\LaporanKejadian;
use Database\Seeders\PetugasSeeder;
use Illuminate\Foundation\Testing\DatabaseMigrations;
use Illuminate\Support\Facades\RateLimiter;
use Laravel\Dusk\Browser;
use Tests\DuskTestCase;

/**
 * Strategi: black-box end-to-end dengan Laravel Dusk.
 *
 * Partisi input: laporan warga dengan kategori aktif, waktu kejadian, lokasi,
 * deskripsi, dan kontak pelapor valid (8-15 digit, boleh diawali +) diterima;
 * kontak pelapor kurang dari 8 digit ditolak dengan pesan validasi server.
 * Partisi hak akses: formulir pelaporan terbuka untuk warga tanpa login; daftar
 * laporan admin hanya untuk Admin BPBD (relawan posko mendapat 403 dan tamu
 * diarahkan ke halaman login).
 *
 * Method test dan partisi yang diwakili:
 * - test_warga_dapat_mengirim_laporan_kejadian: input valid oleh warga tanpa login.
 * - test_kontak_pelapor_kurang_dari_8_digit_ditolak: format kontak pelapor tidak valid.
 * - test_relawan_ditolak_dan_tamu_diarahkan_ke_login: hak akses; relawan 403 dan tamu diarahkan ke login.
 */
class LaporanKejadianTest extends DuskTestCase
{
    use DatabaseMigrations;

    private KategoriBencana $banjir;

    protected function setUp(): void
    {
        parent::setUp();

        RateLimiter::clear(sha1('|127.0.0.1'));
        $this->seed(PetugasSeeder::class);

        $this->banjir = KategoriBencana::create([
            'nama' => 'Banjir',
            'aktif' => true,
        ]);
    }

    public function test_warga_dapat_mengirim_laporan_kejadian(): void
    {
        $this->browse(function (Browser $browser): void {
            $browser->visit('/posko')
                ->deleteCookie(config('session.cookie'))
                ->visitRoute('laporan-kejadian.publik.create')
                ->select('#kategori_bencana_id', (string) $this->banjir->id)
                ->script("document.querySelector('input[name=waktu_kejadian]').value = '2026-11-18T05:00';");

            $browser->type('desa_kelurahan', 'Citeureup')
                ->waitFor('#ketinggian_air')
                ->type('#ketinggian_air', '50-100 cm')
                ->type('lokasi', 'Kp. Cijagra RT 03/RW 07')
                ->type('deskripsi', 'Air Sungai Citarum meluap ke jalan utama.')
                ->type('nama_pelapor', 'Dede Suryana')
                ->type('#kontak_pelapor', '+6281220457781')
                ->press('Kirim Laporan')
                ->waitForText('Laporan berhasil dikirim. Simpan kode pelacakan Anda.')
                ->assertSee('Laporan berhasil dikirim. Simpan kode pelacakan Anda.')
                ->assertSee('LAP-')
                ->assertSee('Menunggu Verifikasi')
                ->assertSee('50-100 cm');
        });

        $this->assertDatabaseHas('laporan_kejadian', [
            'kategori_bencana_id' => $this->banjir->id,
            'desa_kelurahan' => 'Citeureup',
            'ketinggian_air' => '50-100 cm',
            'kontak_pelapor' => '+6281220457781',
        ]);
    }

    public function test_kontak_pelapor_kurang_dari_8_digit_ditolak(): void
    {
        $this->browse(function (Browser $browser): void {
            $browser->visit('/posko')
                ->deleteCookie(config('session.cookie'))
                ->visitRoute('laporan-kejadian.publik.create')
                ->script([
                    "document.querySelector('#kontak_pelapor').form.noValidate = true;",
                    "document.querySelector('input[name=waktu_kejadian]').value = '2026-11-18T05:00';",
                ]);

            $browser->select('#kategori_bencana_id', (string) $this->banjir->id)
                ->type('desa_kelurahan', 'Citeureup')
                ->type('lokasi', 'Kp. Cijagra RT 03/RW 07')
                ->type('deskripsi', 'Air Sungai Citarum meluap.')
                ->type('#kontak_pelapor', '12345')
                ->press('Kirim Laporan')
                ->waitForText('Kontak pelapor harus berupa angka 8 sampai 15 digit, boleh diawali tanda +.')
                ->assertSee('Kontak pelapor harus berupa angka 8 sampai 15 digit, boleh diawali tanda +.');
        });

        $this->assertSame(0, LaporanKejadian::count());
    }

    public function test_relawan_ditolak_dan_tamu_diarahkan_ke_login(): void
    {
        $this->browse(function (Browser $browser): void {
            $this->masukSebagai($browser, 'relawan.bojongsoang@siagabencana.test');
            $browser->visitRoute('laporan-kejadian.index')
                ->assertSee('403 - Akses Ditolak');

            $browser->visit('/posko')
                ->deleteCookie(config('session.cookie'))
                ->visitRoute('laporan-kejadian.index')
                ->waitForLocation('/login')
                ->assertPathIs('/login');
        });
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
