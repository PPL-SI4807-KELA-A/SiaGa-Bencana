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

    public function test_relawan_dapat_melihat_menambah_mengubah_dan_menghapus_catatan_di_poskonya(): void
    {
        $posko = $this->posko('Posko Alpha');
        $pengungsi = Pengungsi::create($this->dataPengungsi(['posko_id' => $posko->id, 'nama' => 'Hendra Gunawan']));
        $relawan = $this->relawan($posko);

        $this->actingAs($relawan)
            ->get(route('kondisi-medis.index', $pengungsi))
            ->assertOk()
            ->assertSee('Hendra Gunawan')
            ->assertSee('Tambah Catatan');

        $this->actingAs($relawan)
            ->post(route('kondisi-medis.store', $pengungsi), $this->dataCatatan([
                'keluhan' => 'Nyeri pada lengan setelah evakuasi',
                'tingkat_kondisi' => 'Sedang',
            ]))
            ->assertRedirect(route('kondisi-medis.index', $pengungsi))
            ->assertSessionHas('success', 'Catatan pemeriksaan berhasil ditambahkan.');

        $catatan = KondisiMedis::query()->where('pengungsi_id', $pengungsi->id)->firstOrFail();
        $this->assertDatabaseHas('kondisi_medis', [
            'id' => $catatan->id,
            'pengungsi_id' => $pengungsi->id,
            'tingkat_kondisi' => 'Sedang',
            'dicatat_oleh' => $relawan->id,
        ]);

        $this->actingAs($relawan)
            ->put(route('kondisi-medis.update', $catatan), $this->dataCatatan([
                'keluhan' => 'Nyeri lengan mulai berkurang',
                'tingkat_kondisi' => 'Berat',
            ]))
            ->assertRedirect(route('kondisi-medis.index', $pengungsi))
            ->assertSessionHas('success', 'Catatan pemeriksaan berhasil diperbarui.');

        $this->assertDatabaseHas('kondisi_medis', [
            'id' => $catatan->id,
            'keluhan' => 'Nyeri lengan mulai berkurang',
            'tingkat_kondisi' => 'Berat',
        ]);

        $this->actingAs($relawan)
            ->delete(route('kondisi-medis.destroy', $catatan))
            ->assertRedirect(route('kondisi-medis.index', $pengungsi))
            ->assertSessionHas('success', 'Catatan pemeriksaan berhasil dihapus.');

        $this->assertDatabaseMissing('kondisi_medis', ['id' => $catatan->id]);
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

    public function test_relawan_posko_lain_tidak_bisa_menambah_mengubah_atau_menghapus_catatan(): void
    {
        $a = $this->posko('Posko Alpha');
        $b = $this->posko('Posko Beta');
        $milikB = Pengungsi::create($this->dataPengungsi(['posko_id' => $b->id]));
        $catatanB = KondisiMedis::create($this->dataCatatan(['pengungsi_id' => $milikB->id, 'keluhan' => 'Catatan milik Beta']));
        $relawanA = $this->relawan($a);

        $this->actingAs($relawanA)
            ->get(route('kondisi-medis.index', $milikB))
            ->assertNotFound();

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

    public function test_admin_hanya_melihat_catatan_dan_ditolak_mengelola(): void
    {
        $posko = $this->posko('Posko Alpha');
        $pengungsi = Pengungsi::create($this->dataPengungsi(['posko_id' => $posko->id, 'nama' => 'Hendra Gunawan']));
        $catatan = KondisiMedis::create($this->dataCatatan(['pengungsi_id' => $pengungsi->id, 'keluhan' => 'Catatan asli']));
        $admin = $this->admin();

        $this->actingAs($admin)
            ->get(route('kondisi-medis.index', $pengungsi))
            ->assertOk()
            ->assertSee('Hendra Gunawan')
            ->assertSee('Catatan asli')
            ->assertDontSee('Tambah Catatan');

        $this->actingAs($admin)->post(route('kondisi-medis.store', $pengungsi), $this->dataCatatan())->assertForbidden();
        $this->actingAs($admin)->put(route('kondisi-medis.update', $catatan), $this->dataCatatan(['keluhan' => 'Diubah']))->assertForbidden();
        $this->actingAs($admin)->delete(route('kondisi-medis.destroy', $catatan))->assertForbidden();

        $this->assertDatabaseHas('kondisi_medis', ['id' => $catatan->id, 'keluhan' => 'Catatan asli']);
        $this->assertDatabaseCount('kondisi_medis', 1);
    }

    public function test_penanda_berat_muncul_dan_hilang_saat_catatan_terbaru_membaik(): void
    {
        $posko = $this->posko('Posko Alpha');
        $pengungsi = Pengungsi::create($this->dataPengungsi(['posko_id' => $posko->id, 'nama' => 'Hendra Gunawan']));
        $relawan = $this->relawan($posko);
        KondisiMedis::create($this->dataCatatan(['pengungsi_id' => $pengungsi->id, 'tingkat_kondisi' => 'Berat']));

        $this->actingAs($relawan)
            ->get(route('pengungsi.index'))
            ->assertOk()
            ->assertSee('Hendra Gunawan')
            ->assertSee('bi-heart-pulse-fill', false)
            ->assertSee('1 orang');

        KondisiMedis::create($this->dataCatatan([
            'pengungsi_id' => $pengungsi->id,
            'tanggal_periksa' => now()->toDateString(),
            'tingkat_kondisi' => 'Ringan',
        ]));

        $this->actingAs($relawan)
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
