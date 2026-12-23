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

    // ===== Model dan status =====

    public function test_status_laporan_default_menunggu_lalu_mengikuti_hasil_verifikasi(): void
    {
        $laporan = $this->laporan();
        $this->assertNull($laporan->verifikasi);
        $this->assertSame('Menunggu Verifikasi', $laporan->status);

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

    // ===== Daftar =====

    public function test_halaman_daftar_menampilkan_judul_dan_menu_sidebar(): void
    {
        $this->laporan();

        $this->get(route('verifikasi-laporan.index'))
            ->assertOk()
            ->assertSee('<title>Verifikasi Laporan - SiaGa Bencana</title>', false)
            ->assertSee('href="' . route('verifikasi-laporan.index') . '"', false);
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

    // ===== Detail dan form =====

    public function test_detail_laporan_belum_diverifikasi_menampilkan_isi_dan_form_simpan(): void
    {
        $laporan = $this->laporan();

        $this->get(route('verifikasi-laporan.show', $laporan))
            ->assertOk()
            ->assertSee('<title>Detail Verifikasi Laporan - SiaGa Bencana</title>', false)
            ->assertSee('LAP-2611-0001')
            ->assertSee('Citeureup')
            ->assertSee('Laporan ini belum diverifikasi.')
            ->assertSee('action="' . route('verifikasi-laporan.store', $laporan) . '"', false)
            ->assertSee('Simpan Hasil Verifikasi')
            ->assertSee('Catatan internal')
            ->assertDontSee('Batalkan Verifikasi');
    }

    public function test_detail_laporan_sudah_diverifikasi_menampilkan_form_ubah_dan_batalkan(): void
    {
        $laporan = $this->laporan();
        $this->verifikasi($laporan);

        $this->get(route('verifikasi-laporan.show', $laporan))
            ->assertOk()
            ->assertSee('action="' . route('verifikasi-laporan.update', $laporan) . '"', false)
            ->assertSee('Simpan Perubahan')
            ->assertSee('Batalkan Verifikasi')
            ->assertSee('Catatan rahasia petugas')
            ->assertDontSee('Simpan Hasil Verifikasi');
    }

    // ===== Simpan =====

    public function test_simpan_terverifikasi_dengan_dan_tanpa_prioritas_berhasil(): void
    {
        $dengan = $this->laporan('LAP-2611-0001');
        $tanpa = $this->laporan('LAP-2611-0002');

        $this->post(route('verifikasi-laporan.store', $dengan), [
            'hasil' => 'Terverifikasi',
            'prioritas' => 'Tinggi',
            'catatan_internal' => 'Cocok dengan laporan relawan',
        ])->assertRedirect(route('verifikasi-laporan.index', ['tab' => 'terverifikasi']));

        $this->assertDatabaseHas('verifikasi_laporan', [
            'laporan_kejadian_id' => $dengan->id,
            'hasil' => 'Terverifikasi',
            'prioritas' => 'Tinggi',
            'user_id' => auth()->id(),
        ]);
        $this->assertSame('Terverifikasi', $dengan->fresh()->status);

        $this->post(route('verifikasi-laporan.store', $tanpa), ['hasil' => 'Terverifikasi'])
            ->assertSessionHasNoErrors();

        $this->assertDatabaseHas('verifikasi_laporan', [
            'laporan_kejadian_id' => $tanpa->id,
            'prioritas' => null,
        ]);
    }

    public function test_penolakan_wajib_disertai_alasan(): void
    {
        $laporan = $this->laporan();

        $this->post(route('verifikasi-laporan.store', $laporan), ['hasil' => 'Ditolak'])
            ->assertSessionHasErrors('alasan');
        $this->assertDatabaseCount('verifikasi_laporan', 0);

        $this->post(route('verifikasi-laporan.store', $laporan), [
            'hasil' => 'Ditolak',
            'alasan' => 'Foto bukan lokasi yang dilaporkan',
        ])->assertSessionHasNoErrors();

        $this->assertSame('Ditolak', $laporan->fresh()->status);
    }

    public function test_hasil_dan_prioritas_harus_valid(): void
    {
        $laporan = $this->laporan();

        $this->post(route('verifikasi-laporan.store', $laporan), [])
            ->assertSessionHasErrors('hasil');

        $this->post(route('verifikasi-laporan.store', $laporan), ['hasil' => 'Mungkin'])
            ->assertSessionHasErrors('hasil');

        $this->post(route('verifikasi-laporan.store', $laporan), [
            'hasil' => 'Terverifikasi',
            'prioritas' => 'Kritis',
        ])->assertSessionHasErrors('prioritas');
    }

    public function test_prioritas_diabaikan_jika_laporan_ditolak(): void
    {
        $laporan = $this->laporan();

        $this->post(route('verifikasi-laporan.store', $laporan), [
            'hasil' => 'Ditolak',
            'alasan' => 'Laporan ganda',
            'prioritas' => 'Tinggi',
        ]);

        $this->assertNull(VerifikasiLaporan::firstOrFail()->prioritas);
    }

    public function test_laporan_tidak_bisa_diverifikasi_dua_kali(): void
    {
        $laporan = $this->laporan();
        $this->verifikasi($laporan);

        $this->post(route('verifikasi-laporan.store', $laporan), ['hasil' => 'Ditolak', 'alasan' => 'x'])
            ->assertRedirect(route('verifikasi-laporan.show', $laporan))
            ->assertSessionHas('error');

        $this->assertDatabaseCount('verifikasi_laporan', 1);
    }

    // ===== Ubah dan batalkan =====

    public function test_ubah_hasil_verifikasi(): void
    {
        $laporan = $this->laporan();
        $this->verifikasi($laporan);

        $this->put(route('verifikasi-laporan.update', $laporan), [
            'hasil' => 'Ditolak',
            'alasan' => 'Setelah dicek ulang, kejadian tidak ditemukan',
        ])->assertRedirect(route('verifikasi-laporan.show', $laporan));

        $this->assertDatabaseHas('verifikasi_laporan', [
            'laporan_kejadian_id' => $laporan->id,
            'hasil' => 'Ditolak',
            'prioritas' => null,
        ]);
        $this->assertSame('Ditolak', $laporan->fresh()->status);
    }

    public function test_ubah_menjadi_ditolak_tanpa_alasan_ditolak_validasi(): void
    {
        $laporan = $this->laporan();
        $this->verifikasi($laporan);

        $this->put(route('verifikasi-laporan.update', $laporan), ['hasil' => 'Ditolak'])
            ->assertSessionHasErrors('alasan');

        $this->assertSame('Terverifikasi', $laporan->fresh()->status);
    }

    public function test_ubah_laporan_yang_belum_diverifikasi_menghasilkan_404(): void
    {
        $laporan = $this->laporan();

        $this->put(route('verifikasi-laporan.update', $laporan), ['hasil' => 'Terverifikasi'])
            ->assertNotFound();
    }

    public function test_batalkan_verifikasi_mengembalikan_laporan_ke_menunggu(): void
    {
        $laporan = $this->laporan();
        $this->verifikasi($laporan);
        $this->assertSame('Terverifikasi', $laporan->fresh()->status);

        $this->delete(route('verifikasi-laporan.destroy', $laporan))
            ->assertRedirect(route('verifikasi-laporan.index', ['tab' => 'menunggu']));

        $this->assertDatabaseCount('verifikasi_laporan', 0);
        $this->assertSame('Menunggu Verifikasi', $laporan->fresh()->status);
    }

    // ===== Sisi Warga/Pelapor =====

    public function test_catatan_internal_tidak_tampil_ke_warga_tetapi_alasan_tampil(): void
    {
        $laporan = $this->laporan();
        $this->verifikasi($laporan, [
            'hasil' => 'Ditolak',
            'prioritas' => null,
            'alasan' => 'Foto bukan lokasi yang dilaporkan',
            'catatan_internal' => 'Catatan rahasia petugas',
        ]);

        $this->get(route('laporan-kejadian.publik.show', $laporan->kode_pelacakan))
            ->assertOk()
            ->assertSee('Ditolak')
            ->assertSee('Foto bukan lokasi yang dilaporkan')
            ->assertDontSee('Catatan rahasia petugas');
    }

    public function test_warga_tidak_bisa_mengubah_atau_membatalkan_laporan_yang_sudah_diverifikasi(): void
    {
        $laporan = $this->laporan();
        $this->verifikasi($laporan);

        $this->put(route('laporan-kejadian.publik.update', $laporan->kode_pelacakan), [
            'kategori_bencana_id' => $laporan->kategori_bencana_id,
            'waktu_kejadian' => '2026-11-18 05:00:00',
            'desa_kelurahan' => 'Citeureup',
            'lokasi' => 'Lokasi diubah warga',
            'deskripsi' => 'Deskripsi diubah',
            'kontak_pelapor' => '081220457781',
        ])->assertSessionHas('error');

        $this->assertDatabaseMissing('laporan_kejadian', ['lokasi' => 'Lokasi diubah warga']);

        $this->delete(route('laporan-kejadian.publik.destroy', $laporan->kode_pelacakan))
            ->assertSessionHas('error');

        $this->assertDatabaseHas('laporan_kejadian', ['id' => $laporan->id]);
    }

    // ===== Hak akses =====

    public function test_pengunjung_dan_relawan_tidak_bisa_mengakses_halaman_verifikasi(): void
    {
        $laporan = $this->laporan();

        auth()->logout();
        $this->get(route('verifikasi-laporan.index'))->assertRedirect();
        $this->post(route('verifikasi-laporan.store', $laporan), ['hasil' => 'Terverifikasi'])->assertRedirect();

        $this->actingAs(User::factory()->relawanPosko(1)->create());
        $respons = $this->get(route('verifikasi-laporan.show', $laporan));
        $this->assertContains($respons->getStatusCode(), [302, 403]);

        $this->post(route('verifikasi-laporan.store', $laporan), ['hasil' => 'Terverifikasi']);
        $this->assertDatabaseCount('verifikasi_laporan', 0);
    }
    public function test_badge_sidebar_sesuai_jumlah_laporan_menunggu(): void
{
    $admin = User::factory()->create();

    $this->actingAs($admin)->get(route('dasbor'))->assertOk()->assertDontSee('class="nav-badge"', false);

    $this->laporan('LAP-2611-0001');
    $this->laporan('LAP-2611-0002');
    $this->verifikasi($this->laporan('LAP-2611-0003'));

    $this->actingAs($admin)->get(route('dasbor'))
        ->assertOk()
        ->assertSee('<span class="nav-badge">2</span>', false);
}
public function test_lonceng_notifikasi_menuju_verifikasi_laporan(): void
{
    $admin = User::factory()->create();
    $tautan = '<a href="'.route('verifikasi-laporan.index').'" class="icon-btn';

    $this->actingAs($admin)->get(route('dasbor'))
        ->assertOk()
        ->assertSee($tautan, false)
        ->assertDontSee('<span class="dot">', false);

    $this->laporan('LAP-2611-0001');

    $this->actingAs($admin)->get(route('dasbor'))
        ->assertOk()
        ->assertSee('<span class="dot">1</span>', false);
}
}
