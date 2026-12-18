<?php

namespace Tests\Feature;

use App\Models\Pengungsi;
use App\Models\Posko;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Tests\TestCase;

class PengungsiTest extends TestCase
{
    use RefreshDatabase;

    public function test_tamu_diarahkan_ke_halaman_login(): void
    {
        $this->get(route('pengungsi.index'))->assertRedirect(route('login'));
    }

    public function test_relawan_mengelola_pengungsi_di_poskonya(): void
    {
        $posko = $this->posko('Posko Alpha', 10);
        $pengungsiAwal = Pengungsi::create($this->data([
            'posko_id' => $posko->id,
            'nama' => 'Rina Marlina',
        ]));
        $relawan = $this->relawan($posko);

        $this->actingAs($relawan)
            ->get(route('pengungsi.index'))
            ->assertOk()
            ->assertSee('Rina Marlina')
            ->assertSee('1 dari 10 jiwa terisi')
            ->assertSee('Kondisi medis Rina Marlina')
            ->assertSee('Kontak darurat Rina Marlina')
            ->assertSee('Tambah Pengungsi');

        $this->actingAs($relawan)
            ->post(route('pengungsi.store'), $this->data([
                'posko_id' => $posko->id,
                'nama' => '  Dewi Lestari  ',
            ]))
            ->assertRedirect(route('pengungsi.index'))
            ->assertSessionHas('success', 'Data pengungsi berhasil ditambahkan.');

        $this->assertDatabaseHas('pengungsi', [
            'nama' => 'Dewi Lestari',
            'status' => 'Aktif',
            'posko_id' => $posko->id,
        ]);
        $pengungsiBaru = Pengungsi::query()->where('nama', 'Dewi Lestari')->firstOrFail();

        $this->actingAs($relawan)
            ->put(route('pengungsi.update', $pengungsiBaru), $this->data([
                'posko_id' => $posko->id,
                'nama' => 'Dewi Lestari Diperbarui',
                'status' => 'Dirujuk ke Fasilitas Kesehatan',
            ]))
            ->assertRedirect(route('pengungsi.index'))
            ->assertSessionHasNoErrors();

        $this->assertDatabaseHas('pengungsi', [
            'id' => $pengungsiBaru->id,
            'nama' => 'Dewi Lestari Diperbarui',
            'status' => 'Dirujuk ke Fasilitas Kesehatan',
            'posko_id' => $posko->id,
        ]);

        $this->actingAs($relawan)
            ->delete(route('pengungsi.destroy', $pengungsiBaru))
            ->assertRedirect(route('pengungsi.index'))
            ->assertSessionHas('success', 'Data pengungsi berhasil dihapus.');

        $this->assertDatabaseMissing('pengungsi', ['id' => $pengungsiBaru->id]);
        $this->assertDatabaseHas('pengungsi', ['id' => $pengungsiAwal->id, 'nama' => 'Rina Marlina']);
    }

    public function test_isian_wajib_nilai_pilihan_dan_status_lama_divalidasi(): void
    {
        $relawan = $this->relawan($this->posko('Posko Alpha'));

        $this->actingAs($relawan)->from(route('pengungsi.index'))
            ->post(route('pengungsi.store'), [])
            ->assertRedirect(route('pengungsi.index'))
            ->assertSessionHasErrors(['nama', 'jenis_kelamin', 'kelompok_usia', 'alamat_asal', 'status']);

        $this->actingAs($relawan)
            ->post(route('pengungsi.store'), $this->data(['kelompok_usia' => 'Remaja']))
            ->assertSessionHasErrors('kelompok_usia');

        $this->actingAs($relawan)
            ->post(route('pengungsi.store'), $this->data(['status' => 'Dirujuk']))
            ->assertSessionHasErrors('status');
    }

    public function test_nik_opsional_tetapi_harus_16_digit(): void
    {
        $relawan = $this->relawan($this->posko('Posko Alpha'));

        $this->actingAs($relawan)->post(route('pengungsi.store'), $this->data(['nik' => '']))->assertSessionHasNoErrors();
        $this->actingAs($relawan)->post(route('pengungsi.store'), $this->data(['nik' => '12345']))->assertSessionHasErrors('nik');
        $this->actingAs($relawan)->post(route('pengungsi.store'), $this->data(['nik' => '12345678901234ab']))->assertSessionHasErrors('nik');

        $this->actingAs($relawan)
            ->post(route('pengungsi.store'), $this->data(['nik' => '3204000000000001']))
            ->assertSessionHasNoErrors();

        $this->assertDatabaseCount('pengungsi', 2);
    }

    public function test_nik_aktif_tidak_boleh_ganda_tetapi_boleh_jika_data_lama_sudah_pulang(): void
    {
        $posko = $this->posko('Posko Alpha');
        $relawan = $this->relawan($posko);
        Pengungsi::create($this->data(['posko_id' => $posko->id, 'nik' => '3204000000000001']));

        $this->actingAs($relawan)
            ->post(route('pengungsi.store'), $this->data(['nik' => '3204000000000001']))
            ->assertSessionHasErrors('nik');

        Pengungsi::query()->update(['status' => 'Kembali ke Rumah']);

        $this->actingAs($relawan)
            ->post(route('pengungsi.store'), $this->data(['nik' => '3204000000000001']))
            ->assertSessionHasNoErrors();
    }

    public function test_pendaftaran_ditolak_jika_posko_penuh(): void
    {
        $posko = $this->posko('Posko Penuh', 3);
        Pengungsi::insert($this->banyak($posko->id, 3));

        $this->actingAs($this->relawan($posko))
            ->post(route('pengungsi.store'), $this->data(['nama' => 'Warga Baru']))
            ->assertSessionHasErrors('kapasitas');

        $this->assertDatabaseMissing('pengungsi', ['nama' => 'Warga Baru']);
    }

    public function test_pendaftaran_ditolak_jika_posko_tidak_beroperasi(): void
    {
        $posko = $this->posko('Posko Tutup');
        $posko->forceFill(['status_operasional' => 'Tidak Beroperasi'])->save();

        $this->actingAs($this->relawan($posko))
            ->post(route('pengungsi.store'), $this->data(['nama' => 'Warga Baru']))
            ->assertSessionHasErrors('kapasitas');
    }

    public function test_admin_melihat_pengungsi_semua_posko_tanpa_tombol_kelola(): void
    {
        $a = $this->posko('Posko Alpha');
        $b = $this->posko('Posko Beta');
        $pengungsiA = Pengungsi::create($this->data(['posko_id' => $a->id, 'nama' => 'Hendra Gunawan']));
        Pengungsi::create($this->data(['posko_id' => $b->id, 'nama' => 'Budi Santoso']));
        $admin = $this->admin();

        $this->actingAs($admin)
            ->get(route('pengungsi.index'))
            ->assertOk()
            ->assertSee('Hendra Gunawan')
            ->assertSee('Budi Santoso')
            ->assertSee('Posko Alpha')
            ->assertSee('Posko Beta')
            ->assertDontSee('Tambah Pengungsi')
            ->assertDontSee('Ubah Hendra Gunawan')
            ->assertDontSee('Hapus Hendra Gunawan')
            ->assertSee('Kondisi medis Hendra Gunawan')
            ->assertSee('Kontak darurat Hendra Gunawan')
            ->assertSee(route('kontak-darurat.index', $pengungsiA), false);

        $this->actingAs($admin)
            ->get(route('pengungsi.index', ['posko' => $b->id]))
            ->assertSee('Budi Santoso')
            ->assertDontSee('Hendra Gunawan');

        $this->actingAs($admin)->post(route('pengungsi.store'), $this->data(['nama' => 'Baru']))->assertForbidden();
        $this->actingAs($admin)
            ->put(route('pengungsi.update', $pengungsiA), $this->data(['nama' => 'Diubah']))
            ->assertForbidden();
        $this->actingAs($admin)
            ->delete(route('pengungsi.destroy', $pengungsiA))
            ->assertForbidden();

        $this->assertDatabaseHas('pengungsi', ['id' => $pengungsiA->id, 'nama' => 'Hendra Gunawan']);
        $this->assertDatabaseMissing('pengungsi', ['nama' => 'Baru']);
    }

    public function test_relawan_posko_2_tidak_melihat_data_pengungsi_posko_1(): void
    {
        $posko1 = $this->poskoDenganId(1, 'Posko Satu');
        $posko2 = $this->poskoDenganId(2, 'Posko Dua');
        $milikPosko1 = Pengungsi::create($this->data(['posko_id' => $posko1->id, 'nama' => 'Hendra Gunawan']));
        Pengungsi::create($this->data(['posko_id' => $posko1->id, 'nama' => 'Ujang Sopandi']));
        Pengungsi::create($this->data(['posko_id' => $posko2->id, 'nama' => 'Budi Santoso']));
        Pengungsi::create($this->data([
            'posko_id' => $posko2->id,
            'nama' => 'Cecep Hidayat',
            'status' => 'Kembali ke Rumah',
        ]));

        $relawanPosko2 = $this->relawan($posko2);

        // Daftar: hanya data posko 2 yang tampil, dan hitungan kapasitas tidak ikut menghitung posko 1.
        $this->actingAs($relawanPosko2)
            ->get(route('pengungsi.index'))
            ->assertOk()
            ->assertSee('Budi Santoso')
            ->assertSee('Cecep Hidayat')
            ->assertSee('Posko Dua')
            ->assertDontSee('Hendra Gunawan')
            ->assertDontSee('Ujang Sopandi')
            ->assertDontSee('Posko Satu')
            ->assertSee('1 dari 100 jiwa terisi');

        // Pencarian nama pengungsi posko 1 tidak menemukan apa pun.
        $this->actingAs($relawanPosko2)
            ->get(route('pengungsi.index', ['q' => 'Budi']))
            ->assertOk()
            ->assertSee('Budi Santoso')
            ->assertDontSee('Cecep Hidayat')
            ->assertDontSee('Hendra Gunawan');

        $this->actingAs($relawanPosko2)
            ->get(route('pengungsi.index', ['q' => 'Hendra']))
            ->assertOk()
            ->assertDontSee('Hendra Gunawan')
            ->assertSee('Tidak ada pengungsi yang sesuai pencarian.');

        // Filter status hanya menghasilkan pengungsi dari posko milik relawan.
        $this->actingAs($relawanPosko2)
            ->get(route('pengungsi.index', ['status' => 'Kembali ke Rumah']))
            ->assertOk()
            ->assertSee('Cecep Hidayat')
            ->assertDontSee('Ujang Sopandi')
            ->assertDontSee('Budi Santoso');

        // Data posko 1 tetap utuh.
        $this->assertDatabaseHas('pengungsi', ['id' => $milikPosko1->id, 'posko_id' => $posko1->id]);

        $this->actingAs($relawanPosko2)
            ->put(route('pengungsi.update', $milikPosko1), $this->data(['nama' => 'Diubah']))
            ->assertNotFound();

        $this->actingAs($relawanPosko2)
            ->delete(route('pengungsi.destroy', $milikPosko1))
            ->assertNotFound();

        $this->assertDatabaseHas('pengungsi', ['id' => $milikPosko1->id, 'nama' => 'Hendra Gunawan', 'posko_id' => $posko1->id]);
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

    private function poskoDenganId(int $id, string $nama, int $kapasitas = 100): Posko
    {
        DB::table('posko')->insert([
            'id' => $id,
            'nama_posko' => $nama,
            'alamat' => 'Jl. Uji No. 1',
            'desa_kelurahan' => 'Bojongsoang',
            'kecamatan' => 'Bojongsoang',
            'penanggung_jawab' => 'Penanggung Jawab Uji',
            'kapasitas' => $kapasitas,
            'created_at' => now(),
            'updated_at' => now(),
        ]);

        return Posko::query()->findOrFail($id);
    }

    private function relawan(Posko $posko): User
    {
        return User::factory()->create(['role' => 'Relawan Posko', 'posko_id' => $posko->id]);
    }

    private function admin(): User
    {
        return User::factory()->create(['role' => 'Admin BPBD', 'posko_id' => null]);
    }

    private function banyak(int $poskoId, int $jumlah): array
    {
        $now = now();

        return array_map(
            fn ($i) => $this->data(['posko_id' => $poskoId, 'nama' => "Warga $i", 'created_at' => $now, 'updated_at' => $now]),
            range(1, $jumlah),
        );
    }

    private function data(array $override = []): array
    {
        return array_merge([
            'nama' => 'Warga Uji',
            'jenis_kelamin' => 'Perempuan',
            'kelompok_usia' => 'Dewasa',
            'alamat_asal' => 'Kp. Cijagra RT 03/RW 07, Citeureup',
            'status' => 'Aktif',
        ], $override);
    }
}
