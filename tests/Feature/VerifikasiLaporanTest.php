<?php

namespace Tests\Feature;

use App\Models\KategoriBencana;
use App\Models\LaporanKejadian;
use App\Models\User;
use App\Models\VerifikasiLaporan;
use Illuminate\Database\QueryException;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class VerifikasiLaporanTest extends TestCase
{
    use RefreshDatabase;

    // Admin BPBD (peran bawaan factory)
    protected function setUp(): void
    {
        parent::setUp();
        $this->actingAs(User::factory()->create());
    }

    private function laporan(string $kode = 'LAP-2611-0001', array $override = []): LaporanKejadian
    {
        $kategori = KategoriBencana::firstOrCreate(['nama' => 'Banjir'], ['aktif' => true]);

        return LaporanKejadian::create(array_merge([
            'kode_pelacakan' => $kode,
            'kategori_bencana_id' => $kategori->id,
            'waktu_kejadian' => '2026-11-18 05:00:00',
            'lokasi' => 'Kp. Cijagra RT 03/RW 07',
            'desa_kelurahan' => 'Citeureup',
            'deskripsi' => 'Air Sungai Citarum meluap.',
            'kontak_pelapor' => '081220457781',
        ], $override));
    }

    private function verifikasi(LaporanKejadian $laporan, array $override = []): VerifikasiLaporan
    {
        return VerifikasiLaporan::create(array_merge([
            'laporan_kejadian_id' => $laporan->id,
            'hasil' => 'Terverifikasi',
            'prioritas' => 'Tinggi',
            'catatan_internal' => 'Catatan rahasia petugas',
        ], $override));
    }

    public function test_laporan_baru_berstatus_menunggu_verifikasi(): void
    {
        $laporan = $this->laporan();

        $this->assertNull($laporan->verifikasi);
        $this->assertSame('Menunggu Verifikasi', $laporan->status);
    }

    public function test_status_laporan_mengikuti_hasil_verifikasi(): void
    {
        $laporan = $this->laporan();

        $v = $this->verifikasi($laporan);
        $this->assertSame('Terverifikasi', $laporan->fresh()->status);

        $v->update(['hasil' => 'Ditolak', 'prioritas' => null, 'alasan' => 'Laporan ganda']);
        $this->assertSame('Ditolak', $laporan->fresh()->status);

        $v->delete();
        $this->assertSame('Menunggu Verifikasi', $laporan->fresh()->status);
    }

    public function test_satu_laporan_hanya_punya_satu_verifikasi(): void
    {
        $laporan = $this->laporan();
        $this->verifikasi($laporan);

        $this->expectException(QueryException::class);
        $this->verifikasi($laporan, ['hasil' => 'Ditolak']);
    }
    public function test_judul_halaman_verifikasi_index(): void
{
    $this->laporan();

    $this->get(route('verifikasi-laporan.index'))
        ->assertOk()
        ->assertSee('<title>Verifikasi Laporan - SiaGa Bencana</title>', false);
}

public function test_tab_menampilkan_laporan_sesuai_status(): void
{
    $this->laporan('LAP-2611-0001');
    $terverifikasi = $this->laporan('LAP-2611-0002');
    $ditolak = $this->laporan('LAP-2611-0003');
    $this->verifikasi($terverifikasi);
    $this->verifikasi($ditolak, ['hasil' => 'Ditolak', 'prioritas' => null, 'alasan' => 'Foto tidak sesuai']);

    $this->get(route('verifikasi-laporan.index'))
        ->assertSee('LAP-2611-0001')
        ->assertDontSee('LAP-2611-0002')
        ->assertDontSee('LAP-2611-0003');

    $this->get(route('verifikasi-laporan.index', ['tab' => 'terverifikasi']))
        ->assertSee('LAP-2611-0002')
        ->assertDontSee('LAP-2611-0001');

    $this->get(route('verifikasi-laporan.index', ['tab' => 'ditolak']))
        ->assertSee('LAP-2611-0003')
        ->assertDontSee('LAP-2611-0001');
}

public function test_tab_tidak_valid_kembali_ke_menunggu_dan_pencarian_berjalan(): void
{
    $this->laporan('LAP-2611-0001');
    $this->laporan('LAP-2611-0002', ['desa_kelurahan' => 'Bojongsoang']);

    $this->get(route('verifikasi-laporan.index', ['tab' => 'ngawur']))
        ->assertOk()
        ->assertSee('LAP-2611-0001');

    $this->get(route('verifikasi-laporan.index', ['q' => 'Bojongsoang']))
        ->assertSee('LAP-2611-0002')
        ->assertDontSee('LAP-2611-0001');
}
}