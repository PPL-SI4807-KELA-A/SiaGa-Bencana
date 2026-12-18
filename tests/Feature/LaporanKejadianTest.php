<?php

namespace Tests\Feature;

use App\Models\KategoriBencana;
use App\Models\LaporanKejadian;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class LaporanKejadianTest extends TestCase
{
    use RefreshDatabase;

    private function kategori(bool $aktif = true, ?string $nama = null): KategoriBencana
    {
        return KategoriBencana::create([
            'nama' => $nama ?? 'Kategori ' . uniqid(),
            'aktif' => $aktif,
        ]);
    }

    private function data(array $override = []): array
    {
        return array_merge([
            'kategori_bencana_id' => $this->kategori()->id,
            'waktu_kejadian' => '2026-11-18 05:00:00',
            'desa_kelurahan' => 'Citeureup',
            'lokasi' => 'Kp. Cijagra RT 03/RW 07',
            'ketinggian_air' => '50-100 cm',
            'deskripsi' => 'Air Sungai Citarum meluap.',
            'nama_pelapor' => 'Dede Suryana',
            'kontak_pelapor' => '081220457781',
        ], $override);
    }

    private function buatLaporan(array $override = []): LaporanKejadian
    {
        return LaporanKejadian::create(array_merge(
            $this->data(),
            ['kode_pelacakan' => 'LAP-2611-0001'],
            $override
        ));
    }

    private function loginAdmin(): void
    {
        $this->actingAs(User::factory()->create());
    }

    // ===== Sisi Warga/Pelapor (tanpa login) =====

    public function test_formulir_menampilkan_informasi_dan_aturan_yang_sesuai(): void
    {
        KategoriBencana::create(['nama' => 'Banjir', 'aktif' => true]);
        KategoriBencana::create(['nama' => 'Kategori Lama', 'aktif' => false]);
        $this->kategori(true, 'Tanah Longsor');

        $this->get(route('laporan-kejadian.publik.create'))
            ->assertOk()
            // Kategori aktif dan nonaktif
            ->assertSee('Banjir')
            ->assertDontSee('Kategori Lama')
            // Penanda kategori banjir
            ->assertSee('data-banjir="1"', false)
            ->assertSee('data-banjir="0"', false)
            // Aturan kontak sesuai validasi server
            ->assertSee('pattern="\+?[0-9]{8,15}"', false)
            ->assertSee('maxlength="16"', false)
            ->assertSee('Boleh diawali tanda +');
    }

    public function test_kirim_laporan_berhasil_dengan_kode_pelacakan(): void
    {
        $response = $this->post(
            route('laporan-kejadian.publik.store'),
            $this->data()
        );

        $laporan = LaporanKejadian::firstOrFail();

        $this->assertMatchesRegularExpression(
            '/^LAP-\d{4}-\d{4}$/',
            $laporan->kode_pelacakan
        );

        $this->assertSame('Menunggu Verifikasi', $laporan->status);

        $response->assertRedirect(
            route('laporan-kejadian.publik.show', $laporan->kode_pelacakan)
        );
    }

    public function test_field_wajib_divalidasi(): void
    {
        $this->post(route('laporan-kejadian.publik.store'), [])
            ->assertSessionHasErrors([
                'kategori_bencana_id',
                'waktu_kejadian',
                'desa_kelurahan',
                'lokasi',
                'deskripsi',
                'kontak_pelapor',
            ]);
    }

    public function test_kategori_nonaktif_ditolak(): void
    {
        $nonaktif = $this->kategori(false);

        $this->post(
            route('laporan-kejadian.publik.store'),
            $this->data(['kategori_bencana_id' => $nonaktif->id])
        )->assertSessionHasErrors('kategori_bencana_id');
    }

    public function test_kontak_menerima_plus_opsional_lalu_8_sampai_15_digit(): void
    {
        $salah = [
            '08122abc4578',
            '0812-2045-7781',
            '+62 8122045778',
            '1234567',
            '1234567890123456',
            '+1234567',
            '+1234567890123456',
            '++6281220457781',
            '6281220457+781',
            '6281220457781+',
            '+',
        ];

        foreach ($salah as $kontak) {
            $this->post(
                route('laporan-kejadian.publik.store'),
                $this->data(['kontak_pelapor' => $kontak])
            )->assertSessionHasErrors('kontak_pelapor');
        }

        $benar = [
            '12345678',
            '123456789012345',
            '081220457781',
            '+12345678',
            '+6281220457781',
            '+123456789012345',
        ];

        foreach ($benar as $kontak) {
            $this->post(
                route('laporan-kejadian.publik.store'),
                $this->data(['kontak_pelapor' => $kontak])
            )->assertSessionHasNoErrors();
        }

        $this->assertDatabaseHas('laporan_kejadian', [
            'kontak_pelapor' => '+6281220457781',
        ]);
    }

    public function test_ketinggian_air_hanya_disimpan_untuk_kategori_banjir(): void
    {
        $banjir = $this->kategori(true, 'Banjir');
        $longsor = $this->kategori(true, 'Tanah Longsor');

        $this->post(
            route('laporan-kejadian.publik.store'),
            $this->data([
                'kategori_bencana_id' => $banjir->id,
                'ketinggian_air' => '50-100 cm',
            ])
        );

        $this->post(
            route('laporan-kejadian.publik.store'),
            $this->data([
                'kategori_bencana_id' => $longsor->id,
                'ketinggian_air' => '50-100 cm',
            ])
        );

        $this->assertSame(
            '50-100 cm',
            LaporanKejadian::where('kategori_bencana_id', $banjir->id)
                ->value('ketinggian_air')
        );

        $this->assertNull(
            LaporanKejadian::where('kategori_bencana_id', $longsor->id)
                ->value('ketinggian_air')
        );
    }

    public function test_foto_jpg_valid_tersimpan(): void
    {
        Storage::fake('public');

        $this->post(
            route('laporan-kejadian.publik.store'),
            $this->data([
                'foto' => UploadedFile::fake()->create(
                    'banjir.jpg',
                    500,
                    'image/jpeg'
                ),
            ])
        )->assertSessionHasNoErrors();

        Storage::disk('public')->assertExists(
            LaporanKejadian::firstOrFail()->foto
        );
    }

    public function test_foto_bukan_jpg_png_atau_lebih_2mb_ditolak(): void
    {
        Storage::fake('public');

        $this->post(
            route('laporan-kejadian.publik.store'),
            $this->data([
                'foto' => UploadedFile::fake()->create(
                    'dokumen.pdf',
                    100,
                    'application/pdf'
                ),
            ])
        )->assertSessionHasErrors('foto');

        $this->post(
            route('laporan-kejadian.publik.store'),
            $this->data([
                'foto' => UploadedFile::fake()->create(
                    'besar.jpg',
                    3000,
                    'image/jpeg'
                ),
            ])
        )->assertSessionHasErrors('foto');
    }

    public function test_cek_kode_ditemukan_dan_tidak_ditemukan(): void
    {
        $laporan = $this->buatLaporan();

        $this->get(
            route('laporan-kejadian.publik.cek', [
                'kode' => 'lap-2611-0001',
            ])
        )->assertRedirect(
            route('laporan-kejadian.publik.show', $laporan->kode_pelacakan)
        );

        $this->get(
            route('laporan-kejadian.publik.cek', [
                'kode' => 'LAP-0000-0000',
            ])
        )
            ->assertOk()
            ->assertSee('tidak ditemukan');
    }

    public function test_halaman_laporan_menampilkan_status(): void
    {
        $laporan = $this->buatLaporan();

        $this->get(
            route('laporan-kejadian.publik.show', $laporan->kode_pelacakan)
        )
            ->assertOk()
            ->assertSee('LAP-2611-0001')
            ->assertSee('Menunggu Verifikasi');
    }

    public function test_perbaiki_laporan_selama_belum_diverifikasi(): void
    {
        $laporan = $this->buatLaporan();

        $this->put(
            route('laporan-kejadian.publik.update', $laporan->kode_pelacakan),
            $this->data([
                'kategori_bencana_id' => $laporan->kategori_bencana_id,
                'lokasi' => 'Lokasi baru',
            ])
        )->assertRedirect(
            route('laporan-kejadian.publik.show', $laporan->kode_pelacakan)
        );

        $this->assertDatabaseHas('laporan_kejadian', [
            'id' => $laporan->id,
            'lokasi' => 'Lokasi baru',
        ]);
    }

    public function test_batalkan_laporan_menghapus_data(): void
    {
        $laporan = $this->buatLaporan();

        $this->delete(
            route('laporan-kejadian.publik.destroy', $laporan->kode_pelacakan)
        )->assertRedirect(route('laporan-kejadian.publik.cek'));

        $this->assertDatabaseMissing('laporan_kejadian', [
            'id' => $laporan->id,
        ]);
    }

    public function test_percobaan_cek_kode_berlebih_ditolak_dengan_status_429(): void
    {
        for ($i = 0; $i < 20; $i++) {
            $this->get(
                route('laporan-kejadian.publik.cek', [
                    'kode' => 'LAP-0000-0000',
                ])
            )->assertOk();
        }

        $this->get(
            route('laporan-kejadian.publik.cek', [
                'kode' => 'LAP-0000-0000',
            ])
        )->assertStatus(429);
    }

    // ===== Sisi Admin BPBD (login) =====

    public function test_admin_dapat_melihat_daftar_detail_dan_judul_halaman(): void
    {
        $this->loginAdmin();
        $laporan = $this->buatLaporan();

        // Halaman daftar laporan
        $this->get(route('laporan-kejadian.index'))
            ->assertOk()
            ->assertSee('LAP-2611-0001')
            ->assertSee(
                '<title>Laporan Kejadian - SiaGa Bencana</title>',
                false
            );

        // Halaman detail laporan
        $this->get(route('laporan-kejadian.show', $laporan->id))
            ->assertOk()
            ->assertSee('Citeureup')
            ->assertSee(
                '<title>Detail Laporan Kejadian - SiaGa Bencana</title>',
                false
            );
    }

    public function test_pengunjung_tanpa_login_tidak_bisa_membuka_halaman_admin(): void
    {
        $laporan = $this->buatLaporan();

        $this->get(route('laporan-kejadian.index'))->assertRedirect();

        $this->get(
            route('laporan-kejadian.show', $laporan->id)
        )->assertRedirect();
    }

    public function test_kategori_yang_dipakai_laporan_dinonaktifkan_saat_dihapus(): void
    {
        $this->loginAdmin();
        $laporan = $this->buatLaporan();
        $kategori = $laporan->kategori;

        $this->delete(route('kategori-bencana.destroy', $kategori));

        $this->assertDatabaseHas('kategori_bencana', [
            'id' => $kategori->id,
            'aktif' => false,
        ]);
    }
}
