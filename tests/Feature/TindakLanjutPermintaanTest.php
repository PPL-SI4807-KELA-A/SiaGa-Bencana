<?php

namespace Tests\Feature;

use App\Models\PermintaanMendesak;
use App\Models\TindakLanjutPermintaan;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Tests\TestCase;

class TindakLanjutPermintaanTest extends TestCase
{
    use RefreshDatabase;

    public function test_tamu_diarahkan_ke_login_untuk_semua_route(): void
    {
        $permintaan = $this->buatPermintaan();
        $tindakLanjut = $this->buatTindakLanjut($permintaan);
        $aksi = $this->semuaAksiRoute($permintaan, $tindakLanjut);

        foreach ($aksi as $kirim) {
            $kirim()->assertRedirect(route('login'));
        }
    }

    public function test_pengguna_dengan_peran_lain_mendapat_403_di_semua_route(): void
    {
        $permintaan = $this->buatPermintaan();
        $tindakLanjut = $this->buatTindakLanjut($permintaan);
        $pengguna = User::factory()->create();
        $pengguna->role = 'Warga/Pelapor';
        $this->actingAs($pengguna);

        foreach ($this->semuaAksiRoute($permintaan, $tindakLanjut) as $kirim) {
            $kirim()->assertForbidden();
        }
    }

    public function test_admin_dapat_membuka_antrean_form_dan_menyimpan_tindak_lanjut(): void
    {
        $this->actingAs(User::factory()->create());
        $permintaan = $this->buatPermintaan(['posko' => 'Posko Lembang']);

        $this->get(route('tindak-lanjut-permintaan.index'))
            ->assertOk()
            ->assertSee($permintaan->kode_pelacakan);
        $this->get(route('tindak-lanjut-permintaan.create'))
            ->assertOk()
            ->assertSee($permintaan->kode_pelacakan);

        $this->post(route('tindak-lanjut-permintaan.store'), $this->dataValid($permintaan))
            ->assertRedirect(route('tindak-lanjut-permintaan.index'))
            ->assertSessionHas('success', 'Tindak lanjut permintaan berhasil ditambahkan.');

        $this->assertDatabaseHas('tindak_lanjut_permintaan', [
            'permintaan_id' => $permintaan->id,
            'prioritas' => 'Sedang',
            'status' => 'Diproses',
        ]);
    }

    public function test_relawan_dapat_membuka_antrean_form_dan_menyimpan_tindak_lanjut_tanpa_filter_posko(): void
    {
        $this->actingAs(User::factory()->relawanPosko(1)->create());
        $permintaan = $this->buatPermintaan(['posko' => 'Posko Yang Bukan Milik Relawan']);

        $this->get(route('tindak-lanjut-permintaan.index'))
            ->assertOk()
            ->assertSee($permintaan->kode_pelacakan);
        $this->get(route('tindak-lanjut-permintaan.create'))
            ->assertOk()
            ->assertSee($permintaan->kode_pelacakan);

        $this->post(route('tindak-lanjut-permintaan.store'), $this->dataValid($permintaan))
            ->assertRedirect(route('tindak-lanjut-permintaan.index'))
            ->assertSessionHas('success', 'Tindak lanjut permintaan berhasil ditambahkan.');

        $this->assertDatabaseHas('tindak_lanjut_permintaan', [
            'permintaan_id' => $permintaan->id,
            'prioritas' => 'Sedang',
            'status' => 'Diproses',
        ]);
    }

    public function test_antrean_diurutkan_berdasarkan_prioritas_lalu_waktu_pengajuan(): void
    {
        $this->actingAs(User::factory()->create());

        $tinggiLama = $this->buatPermintaan();
        $this->aturWaktuPengajuan($tinggiLama, '2026-01-01 08:00:00');
        $this->buatTindakLanjut($tinggiLama, ['prioritas' => 'Tinggi']);

        $tinggiBaru = $this->buatPermintaan();
        $this->aturWaktuPengajuan($tinggiBaru, '2026-01-02 08:00:00');
        $this->buatTindakLanjut($tinggiBaru, ['prioritas' => 'Tinggi']);

        $sedang = $this->buatPermintaan();
        $this->aturWaktuPengajuan($sedang, '2025-12-01 08:00:00');
        $this->buatTindakLanjut($sedang, ['prioritas' => 'Sedang']);

        $rendah = $this->buatPermintaan();
        $this->aturWaktuPengajuan($rendah, '2025-11-01 08:00:00');
        $this->buatTindakLanjut($rendah, ['prioritas' => 'Rendah']);

        $tanpaTindakLanjut = $this->buatPermintaan();
        $this->aturWaktuPengajuan($tanpaTindakLanjut, '2020-01-01 08:00:00');

        $this->get(route('tindak-lanjut-permintaan.index'))
            ->assertOk()
            ->assertSeeInOrder([
                $tinggiLama->kode_pelacakan,
                $tinggiBaru->kode_pelacakan,
                $sedang->kode_pelacakan,
                $rendah->kode_pelacakan,
                $tanpaTindakLanjut->kode_pelacakan,
            ]);
    }

    public function test_validasi_memeriksa_field_wajib_nilai_valid_dan_permintaan_yang_ada(): void
    {
        $this->actingAs(User::factory()->create());
        $permintaan = $this->buatPermintaan();

        $this->from(route('tindak-lanjut-permintaan.create'))
            ->post(route('tindak-lanjut-permintaan.store'), [
                'permintaan_id' => $permintaan->id,
            ])
            ->assertRedirect(route('tindak-lanjut-permintaan.create'))
            ->assertSessionHasErrors(['prioritas', 'status']);
        $this->assertValidationMessage('prioritas', 'Prioritas wajib dipilih.');
        $this->assertValidationMessage('status', 'Status wajib dipilih.');

        $this->from(route('tindak-lanjut-permintaan.create'))
            ->post(route('tindak-lanjut-permintaan.store'), $this->dataValid($permintaan, [
                'permintaan_id' => 999999,
                'prioritas' => 'Kritis',
                'status' => 'Selesai',
            ]))
            ->assertRedirect(route('tindak-lanjut-permintaan.create'))
            ->assertSessionHasErrors(['permintaan_id', 'prioritas', 'status']);
        $this->assertValidationMessage('permintaan_id', 'Permintaan yang dipilih tidak ditemukan.');
        $this->assertValidationMessage('prioritas', 'Prioritas yang dipilih tidak valid.');
        $this->assertValidationMessage('status', 'Status yang dipilih tidak valid.');
    }

    public function test_status_ditolak_mewajibkan_alasan(): void
    {
        $this->actingAs(User::factory()->create());
        $permintaan = $this->buatPermintaan();
        $tindakLanjut = $this->buatTindakLanjut($permintaan);

        $this->from(route('tindak-lanjut-permintaan.create'))
            ->post(route('tindak-lanjut-permintaan.store'), $this->dataValid($permintaan, [
                'status' => 'Ditolak',
                'alasan' => '',
            ]))
            ->assertRedirect(route('tindak-lanjut-permintaan.create'))
            ->assertSessionHasErrors('alasan');

        $this->assertValidationMessage('alasan', 'Alasan wajib diisi jika status Ditolak.');

        $this->from(route('tindak-lanjut-permintaan.edit', $tindakLanjut))
            ->put(route('tindak-lanjut-permintaan.update', $tindakLanjut), $this->dataValid($permintaan, [
                'status' => 'Ditolak',
                'alasan' => '',
            ]))
            ->assertRedirect(route('tindak-lanjut-permintaan.edit', $tindakLanjut))
            ->assertSessionHasErrors('alasan');

        $this->assertValidationMessage('alasan', 'Alasan wajib diisi jika status Ditolak.');
    }

    public function test_alasan_dikosongkan_jika_status_bukan_ditolak(): void
    {
        $this->actingAs(User::factory()->create());
        $permintaan = $this->buatPermintaan();

        $this->post(route('tindak-lanjut-permintaan.store'), $this->dataValid($permintaan, [
            'alasan' => 'Alasan ini tidak berlaku untuk status Diproses.',
        ]))->assertRedirect(route('tindak-lanjut-permintaan.index'));

        $tindakLanjut = TindakLanjutPermintaan::query()->firstOrFail();
        $this->assertNull($tindakLanjut->alasan);

        $this->put(route('tindak-lanjut-permintaan.update', $tindakLanjut), $this->dataValid($permintaan, [
            'prioritas' => 'Tinggi',
            'status' => 'Terpenuhi',
            'alasan' => 'Alasan lama harus dihapus.',
        ]))->assertRedirect(route('tindak-lanjut-permintaan.index'));

        $this->assertNull($tindakLanjut->fresh()->alasan);
    }

    public function test_tindak_lanjut_lama_tidak_bisa_diubah_atau_dihapus(): void
    {
        $this->actingAs(User::factory()->create());
        $permintaan = $this->buatPermintaan();
        $lama = $this->buatTindakLanjut($permintaan, ['prioritas' => 'Rendah']);
        $terakhir = $this->buatTindakLanjut($permintaan, ['prioritas' => 'Tinggi']);

        $this->put(route('tindak-lanjut-permintaan.update', $lama), $this->dataValid($permintaan, [
            'prioritas' => 'Sedang',
        ]))->assertForbidden();

        $this->delete(route('tindak-lanjut-permintaan.destroy', $lama))
            ->assertForbidden();

        $this->assertDatabaseHas('tindak_lanjut_permintaan', [
            'id' => $lama->id,
            'prioritas' => 'Rendah',
        ]);
        $this->assertDatabaseHas('tindak_lanjut_permintaan', [
            'id' => $terakhir->id,
            'prioritas' => 'Tinggi',
        ]);
    }

    public function test_status_permintaan_mengikuti_tindak_lanjut_terakhir_dan_kembali_diajukan_jika_riwayat_habis(): void
    {
        $this->actingAs(User::factory()->create());
        $permintaan = $this->buatPermintaan();

        $this->post(route('tindak-lanjut-permintaan.store'), $this->dataValid($permintaan, [
            'status' => 'Diproses',
        ]))->assertRedirect(route('tindak-lanjut-permintaan.index'));
        $pertama = TindakLanjutPermintaan::query()->orderByDesc('id')->firstOrFail();
        $this->assertDatabaseHas('permintaan_mendesak', [
            'id' => $permintaan->id,
            'status' => 'Diproses',
        ]);

        $this->post(route('tindak-lanjut-permintaan.store'), $this->dataValid($permintaan, [
            'prioritas' => 'Tinggi',
            'status' => 'Terpenuhi',
        ]))->assertRedirect(route('tindak-lanjut-permintaan.index'));
        $terakhir = TindakLanjutPermintaan::query()->orderByDesc('id')->firstOrFail();
        $this->assertDatabaseHas('permintaan_mendesak', [
            'id' => $permintaan->id,
            'status' => 'Terpenuhi',
        ]);

        $this->put(route('tindak-lanjut-permintaan.update', $terakhir), $this->dataValid($permintaan, [
            'prioritas' => 'Sedang',
            'status' => 'Ditolak',
            'alasan' => 'Kebutuhan tidak dapat dipenuhi.',
        ]))->assertRedirect(route('tindak-lanjut-permintaan.index'));
        $this->assertDatabaseHas('permintaan_mendesak', [
            'id' => $permintaan->id,
            'status' => 'Ditolak',
        ]);

        $this->delete(route('tindak-lanjut-permintaan.destroy', $terakhir))
            ->assertRedirect(route('tindak-lanjut-permintaan.index'));
        $this->assertDatabaseHas('permintaan_mendesak', [
            'id' => $permintaan->id,
            'status' => 'Diproses',
        ]);

        $this->delete(route('tindak-lanjut-permintaan.destroy', $pertama))
            ->assertRedirect(route('tindak-lanjut-permintaan.index'));
        $this->assertDatabaseHas('permintaan_mendesak', [
            'id' => $permintaan->id,
            'status' => 'Diajukan',
        ]);
        $this->assertDatabaseMissing('tindak_lanjut_permintaan', [
            'permintaan_id' => $permintaan->id,
        ]);
    }

    private function semuaAksiRoute(PermintaanMendesak $permintaan, TindakLanjutPermintaan $tindakLanjut): array
    {
        return [
            fn () => $this->get(route('tindak-lanjut-permintaan.index')),
            fn () => $this->get(route('tindak-lanjut-permintaan.create')),
            fn () => $this->post(route('tindak-lanjut-permintaan.store'), $this->dataValid($permintaan)),
            fn () => $this->get(route('tindak-lanjut-permintaan.edit', $tindakLanjut)),
            fn () => $this->put(route('tindak-lanjut-permintaan.update', $tindakLanjut), $this->dataValid($permintaan)),
            fn () => $this->delete(route('tindak-lanjut-permintaan.destroy', $tindakLanjut)),
        ];
    }

    private function buatPermintaan(array $override = []): PermintaanMendesak
    {
        return PermintaanMendesak::create(array_merge([
            'jenis_kebutuhan' => 'Air bersih',
            'perkiraan_jumlah' => 50,
            'lokasi' => 'Kampung Uji',
            'nomor_kontak' => '+628123456789',
            'posko' => null,
        ], $override));
    }

    private function buatTindakLanjut(PermintaanMendesak $permintaan, array $override = []): TindakLanjutPermintaan
    {
        return TindakLanjutPermintaan::create(array_merge([
            'permintaan_id' => $permintaan->id,
            'prioritas' => 'Sedang',
            'status' => 'Diproses',
            'alasan' => null,
        ], $override));
    }

    private function dataValid(PermintaanMendesak $permintaan, array $override = []): array
    {
        return array_merge([
            'permintaan_id' => $permintaan->id,
            'prioritas' => 'Sedang',
            'status' => 'Diproses',
            'alasan' => null,
        ], $override);
    }

    private function aturWaktuPengajuan(PermintaanMendesak $permintaan, string $waktu): void
    {
        DB::table('permintaan_mendesak')
            ->where('id', $permintaan->id)
            ->update(['created_at' => $waktu]);
    }

    private function assertValidationMessage(string $field, string $pesan): void
    {
        $errors = session('errors');
        $this->assertNotNull($errors);
        $this->assertSame($pesan, $errors->getBag('default')->first($field));
    }
}
