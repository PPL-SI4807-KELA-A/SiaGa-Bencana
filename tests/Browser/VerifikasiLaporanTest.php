<?php

namespace Tests\Browser;

use App\Models\KategoriBencana;
use App\Models\LaporanKejadian;
use App\Models\User;
use App\Models\VerifikasiLaporan;
use Illuminate\Foundation\Testing\DatabaseMigrations;
use Laravel\Dusk\Browser;
use Tests\DuskTestCase;

class VerifikasiLaporanTest extends DuskTestCase
{
    use DatabaseMigrations;

    private function buatLaporan(string $kode = 'LAP-2611-9001'): LaporanKejadian
    {
        $kategori = KategoriBencana::firstOrCreate(['nama' => 'Banjir'], ['aktif' => true]);

        return LaporanKejadian::create([
            'kode_pelacakan' => $kode,
            'kategori_bencana_id' => $kategori->id,
            'waktu_kejadian' => '2026-11-18 05:00:00',
            'lokasi' => 'Kp. Cijagra RT 03/RW 07',
            'desa_kelurahan' => 'Citeureup',
            'deskripsi' => 'Air Sungai Citarum meluap.',
            'kontak_pelapor' => '081220457781',
        ]);
    }

    public function test_admin_memverifikasi_laporan_dari_halaman_detail(): void
    {
        $admin = User::factory()->create();
        $laporan = $this->buatLaporan();

        $this->browse(function (Browser $browser) use ($admin, $laporan) {
            $browser->loginAs($admin)
                ->visit('/verifikasi-laporan')
                ->assertSee('Verifikasi Laporan')
                ->assertSee('LAP-2611-9001')
                ->visit('/verifikasi-laporan/' . $laporan->id)
                ->assertSee('Laporan ini belum diverifikasi.')
                ->radio('hasil', 'Terverifikasi')
                ->radio('prioritas', 'Tinggi')
                ->press('Simpan Hasil Verifikasi')
                ->waitForText('Hasil verifikasi berhasil disimpan.')
                ->assertPathIs('/verifikasi-laporan')
                ->assertSee('LAP-2611-9001');
        });

        $this->assertSame('Terverifikasi', $laporan->fresh()->status);
    }

    public function test_penolakan_tanpa_alasan_menampilkan_pesan_kesalahan(): void
    {
        $admin = User::factory()->create();
        $laporan = $this->buatLaporan();

        $this->browse(function (Browser $browser) use ($admin, $laporan) {
            $browser->loginAs($admin)
                ->visit('/verifikasi-laporan/' . $laporan->id)
                ->radio('hasil', 'Ditolak')
                ->press('Simpan Hasil Verifikasi')
                ->waitForText('Alasan penolakan wajib diisi jika laporan ditolak.');
        });

        $this->assertDatabaseCount('verifikasi_laporan', 0);
    }

    public function test_admin_membatalkan_verifikasi_dan_laporan_kembali_menunggu(): void
    {
        $admin = User::factory()->create();
        $laporan = $this->buatLaporan();
        VerifikasiLaporan::create([
            'laporan_kejadian_id' => $laporan->id,
            'hasil' => 'Terverifikasi',
            'prioritas' => 'Tinggi',
        ]);

        $this->browse(function (Browser $browser) use ($admin, $laporan) {
            $browser->loginAs($admin)
                ->visit('/verifikasi-laporan/' . $laporan->id)
                ->press('Batalkan Verifikasi')
                ->waitForDialog()
                ->acceptDialog()
                ->waitForText('Verifikasi dibatalkan.')
                ->assertPathIs('/verifikasi-laporan');
        });

        $this->assertSame('Menunggu Verifikasi', $laporan->fresh()->status);
    }
}