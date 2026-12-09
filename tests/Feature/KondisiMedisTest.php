<?php

namespace Tests\Feature;

use App\Models\KondisiMedis;
use App\Models\Pengungsi;
use App\Models\Posko;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class KondisiMedisTest extends TestCase
{
    use RefreshDatabase;

    public function test_tamu_diarahkan_ke_halaman_login(): void
    {
        $pengungsi = Pengungsi::create($this->dataPengungsi(['posko_id' => 1]));

        $this->get(route('kondisi-medis.index', $pengungsi))->assertRedirect(route('login'));
    }

    public function test_relawan_melihat_riwayat_pemeriksaan_pengungsi_di_poskonya(): void
    {
        $posko = $this->posko('Posko Alpha');
        $pengungsi = Pengungsi::create($this->dataPengungsi(['posko_id' => $posko->id, 'nama' => 'Hendra Gunawan']));
        KondisiMedis::create($this->dataCatatan(['pengungsi_id' => $pengungsi->id, 'keluhan' => 'Demam tinggi sejak semalam']));

        $this->actingAs($this->relawan($posko))
            ->get(route('kondisi-medis.index', $pengungsi))
            ->assertOk()
            ->assertSee('Hendra Gunawan')
            ->assertSee('Demam tinggi sejak semalam')
            ->assertSee('Tambah Catatan');
    }

    public function test_relawan_tidak_bisa_melihat_catatan_pengungsi_posko_lain(): void
    {
        $a = $this->posko('Posko Alpha');
        $b = $this->posko('Posko Beta');
        $milikB = Pengungsi::create($this->dataPengungsi(['posko_id' => $b->id]));
        KondisiMedis::create($this->dataCatatan(['pengungsi_id' => $milikB->id]));

        $this->actingAs($this->relawan($a))
            ->get(route('kondisi-medis.index', $milikB))
            ->assertNotFound();
    }

    public function test_catatan_pemeriksaan_valid_disimpan(): void
    {
        $posko = $this->posko('Posko Alpha');
        $pengungsi = Pengungsi::create($this->dataPengungsi(['posko_id' => $posko->id]));
        $relawan = $this->relawan($posko);

        $this->actingAs($relawan)
            ->post(route('kondisi-medis.store', $pengungsi), $this->dataCatatan(['tingkat_kondisi' => 'Berat']))
            ->assertRedirect(route('kondisi-medis.index', $pengungsi))
            ->assertSessionHas('success', 'Catatan pemeriksaan berhasil ditambahkan.');

        $this->assertDatabaseHas('kondisi_medis', [
            'pengungsi_id' => $pengungsi->id,
            'tingkat_kondisi' => 'Berat',
            'dicatat_oleh' => $relawan->id,
        ]);
    }

    public function test_semua_isian_wajib_dan_nilai_divalidasi(): void
    {
        $posko = $this->posko('Posko Alpha');
        $pengungsi = Pengungsi::create($this->dataPengungsi(['posko_id' => $posko->id]));
        $relawan = $this->relawan($posko);

        $this->actingAs($relawan)->from(route('kondisi-medis.index', $pengungsi))
            ->post(route('kondisi-medis.store', $pengungsi), [])
            ->assertRedirect(route('kondisi-medis.index', $pengungsi))
            ->assertSessionHasErrors(['tanggal_periksa', 'keluhan', 'tingkat_kondisi', 'tindakan']);

        $this->actingAs($relawan)
            ->post(route('kondisi-medis.store', $pengungsi), $this->dataCatatan(['tingkat_kondisi' => 'Kritis']))
            ->assertSessionHasErrors('tingkat_kondisi');

        $this->actingAs($relawan)
            ->post(route('kondisi-medis.store', $pengungsi), $this->dataCatatan(['tanggal_periksa' => now()->addDay()->toDateString()]))
            ->assertSessionHasErrors('tanggal_periksa');

        $this->assertDatabaseCount('kondisi_medis', 0);
    }

    public function test_ubah_catatan_berhasil(): void
    {
        $posko = $this->posko('Posko Alpha');
        $pengungsi = Pengungsi::create($this->dataPengungsi(['posko_id' => $posko->id]));
        $catatan = KondisiMedis::create($this->dataCatatan(['pengungsi_id' => $pengungsi->id, 'tingkat_kondisi' => 'Ringan']));

        $this->actingAs($this->relawan($posko))
            ->put(route('kondisi-medis.update', $catatan), $this->dataCatatan([
                'keluhan' => 'Keluhan diperbarui',
                'tingkat_kondisi' => 'Berat',
            ]))
            ->assertRedirect(route('kondisi-medis.index', $pengungsi))
            ->assertSessionHas('success', 'Catatan pemeriksaan berhasil diperbarui.');

        $this->assertDatabaseHas('kondisi_medis', [
            'id' => $catatan->id,
            'keluhan' => 'Keluhan diperbarui',
            'tingkat_kondisi' => 'Berat',
        ]);
    }

    public function test_hapus_catatan_berhasil(): void
    {
        $posko = $this->posko('Posko Alpha');
        $pengungsi = Pengungsi::create($this->dataPengungsi(['posko_id' => $posko->id]));
        $catatan = KondisiMedis::create($this->dataCatatan(['pengungsi_id' => $pengungsi->id]));

        $this->actingAs($this->relawan($posko))
            ->delete(route('kondisi-medis.destroy', $catatan))
            ->assertRedirect(route('kondisi-medis.index', $pengungsi))
            ->assertSessionHas('success', 'Catatan pemeriksaan berhasil dihapus.');

        $this->assertDatabaseMissing('kondisi_medis', ['id' => $catatan->id]);
    }

    public function test_relawan_posko_lain_tidak_bisa_menambah_mengubah_atau_menghapus_catatan(): void
    {
        $a = $this->posko('Posko Alpha');
        $b = $this->posko('Posko Beta');
        $milikB = Pengungsi::create($this->dataPengungsi(['posko_id' => $b->id]));
        $catatanB = KondisiMedis::create($this->dataCatatan(['pengungsi_id' => $milikB->id, 'keluhan' => 'Catatan milik Beta']));
        $relawanA = $this->relawan($a);

        $this->actingAs($relawanA)
            ->post(route('kondisi-medis.store', $milikB), $this->dataCatatan())
            ->assertNotFound();

        $this->actingAs($relawanA)
            ->put(route('kondisi-medis.update', $catatanB), $this->dataCatatan(['keluhan' => 'Diubah']))
            ->assertNotFound();

        $this->actingAs($relawanA)
            ->delete(route('kondisi-medis.destroy', $catatanB))
            ->assertNotFound();

        $this->assertDatabaseHas('kondisi_medis', ['id' => $catatanB->id, 'keluhan' => 'Catatan milik Beta']);
        $this->assertDatabaseCount('kondisi_medis', 1);
    }

    public function test_admin_hanya_melihat_catatan_tanpa_tombol_kelola(): void
    {
        $posko = $this->posko('Posko Alpha');
        $pengungsi = Pengungsi::create($this->dataPengungsi(['posko_id' => $posko->id, 'nama' => 'Hendra Gunawan']));
        KondisiMedis::create($this->dataCatatan(['pengungsi_id' => $pengungsi->id, 'keluhan' => 'Demam tinggi sejak semalam']));

        $this->actingAs($this->admin())
            ->get(route('kondisi-medis.index', $pengungsi))
            ->assertOk()
            ->assertSee('Hendra Gunawan')
            ->assertSee('Demam tinggi sejak semalam')
            ->assertDontSee('Tambah Catatan');
    }

    public function test_admin_tidak_boleh_menambah_mengubah_atau_menghapus_catatan(): void
    {
        $posko = $this->posko('Posko Alpha');
        $pengungsi = Pengungsi::create($this->dataPengungsi(['posko_id' => $posko->id]));
        $catatan = KondisiMedis::create($this->dataCatatan(['pengungsi_id' => $pengungsi->id, 'keluhan' => 'Catatan asli']));
        $admin = $this->admin();

        $this->actingAs($admin)->post(route('kondisi-medis.store', $pengungsi), $this->dataCatatan())->assertForbidden();
        $this->actingAs($admin)->put(route('kondisi-medis.update', $catatan), $this->dataCatatan(['keluhan' => 'Diubah']))->assertForbidden();
        $this->actingAs($admin)->delete(route('kondisi-medis.destroy', $catatan))->assertForbidden();

        $this->assertDatabaseHas('kondisi_medis', ['id' => $catatan->id, 'keluhan' => 'Catatan asli']);
        $this->assertDatabaseCount('kondisi_medis', 1);
    }

    public function test_pengungsi_berkondisi_berat_diberi_penanda_di_daftar_pengungsi(): void
    {
        $posko = $this->posko('Posko Alpha');
        $berat = Pengungsi::create($this->dataPengungsi(['posko_id' => $posko->id, 'nama' => 'Hendra Gunawan']));
        KondisiMedis::create($this->dataCatatan(['pengungsi_id' => $berat->id, 'tingkat_kondisi' => 'Berat']));

        $this->actingAs($this->relawan($posko))
            ->get(route('pengungsi.index'))
            ->assertOk()
            ->assertSee('Hendra Gunawan')
            ->assertSee('bi-heart-pulse-fill', false)
            ->assertSee('1 orang');
    }

    public function test_penanda_berat_hilang_jika_catatan_terbaru_sudah_membaik(): void
    {
        $posko = $this->posko('Posko Alpha');
        $pengungsi = Pengungsi::create($this->dataPengungsi(['posko_id' => $posko->id, 'nama' => 'Hendra Gunawan']));
        KondisiMedis::create($this->dataCatatan([
            'pengungsi_id' => $pengungsi->id,
            'tanggal_periksa' => now()->subDays(3)->toDateString(),
            'tingkat_kondisi' => 'Berat',
        ]));
        KondisiMedis::create($this->dataCatatan([
            'pengungsi_id' => $pengungsi->id,
            'tanggal_periksa' => now()->toDateString(),
            'tingkat_kondisi' => 'Ringan',
        ]));

        $this->actingAs($this->relawan($posko))
            ->get(route('pengungsi.index'))
            ->assertOk()
            ->assertSee('Hendra Gunawan')
            ->assertDontSee('bi-heart-pulse-fill', false)
            ->assertSee('Tidak ada kondisi medis berat');
    }

    private function posko(string $nama, int $kapasitas = 250): Posko
    {
        return Posko::create([
            'nama_posko' => $nama,
            'alamat' => 'Jl. Uji No. 1',
            'desa_kelurahan' => 'Bojongsoang',
            'kecamatan' => 'Bojongsoang',
            'penanggung_jawab' => 'Penanggung Jawab Uji',
            'kapasitas' => $kapasitas,
        ]);
    }

    private function relawan(Posko $posko): User
    {
        return User::factory()->create(['role' => 'Relawan Posko', 'posko_id' => $posko->id]);
    }

    private function admin(): User
    {
        return User::factory()->create(['role' => 'Admin BPBD', 'posko_id' => null]);
    }

    private function dataPengungsi(array $override = []): array
    {
        return array_merge([
            'posko_id' => 1,
            'nama' => 'Warga Uji',
            'jenis_kelamin' => 'Perempuan',
            'kelompok_usia' => 'Dewasa',
            'alamat_asal' => 'Kp. Cijagra RT 03/RW 07, Citeureup',
            'status' => 'Aktif',
        ], $override);
    }

    private function dataCatatan(array $override = []): array
    {
        return array_merge([
            'tanggal_periksa' => now()->toDateString(),
            'keluhan' => 'Demam tinggi sejak semalam',
            'tingkat_kondisi' => 'Sedang',
            'tindakan' => 'Diberi obat penurun panas',
        ], $override);
    }
}
