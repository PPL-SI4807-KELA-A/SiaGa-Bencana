<?php

namespace Tests\Feature;

use App\Models\KontakDarurat;
use App\Models\Pengungsi;
use App\Models\Posko;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class KontakDaruratTest extends TestCase
{
    use RefreshDatabase;

    public function test_relawan_dapat_melihat_menambah_mengubah_dan_menghapus_kontak_di_poskonya(): void
    {
        $posko = $this->posko('Posko Alpha');
        $pengungsi = Pengungsi::create($this->dataPengungsi([
            'posko_id' => $posko->id,
            'nama' => 'Hendra Gunawan',
        ]));
        $kontakLama = KontakDarurat::create($this->dataKontak([
            'pengungsi_id' => $pengungsi->id,
            'nama_kontak' => 'Sari Gunawan',
            'no_telepon' => '081234567890',
        ]));
        $relawan = $this->relawan($posko);

        $this->actingAs($relawan)
            ->get(route('kontak-darurat.index', $pengungsi))
            ->assertOk()
            ->assertSee('Hendra Gunawan')
            ->assertSee('Sari Gunawan')
            ->assertSee('081234567890')
            ->assertSee('tel:081234567890', false)
            ->assertSee('Tambah Kontak');
        $this->actingAs($relawan)
            ->post(route('kontak-darurat.store', $pengungsi), $this->dataKontak([
                'nama_kontak' => '  Ratih Kurnia  ',
                'hubungan' => 'Kakak',
                'no_telepon' => '081234567891',
            ]))
            ->assertRedirect(route('kontak-darurat.index', $pengungsi))
            ->assertSessionHas('success', 'Kontak darurat berhasil ditambahkan.');

        $this->assertDatabaseHas('kontak_darurat', [
            'pengungsi_id' => $pengungsi->id,
            'nama_kontak' => 'Ratih Kurnia',
            'hubungan' => 'Kakak',
            'no_telepon' => '081234567891',
        ]);
        $kontakBaru = KontakDarurat::query()->where('no_telepon', '081234567891')->firstOrFail();

        $this->actingAs($relawan)
            ->put(route('kontak-darurat.update', $kontakBaru), $this->dataKontak([
                'nama_kontak' => 'Ratih Kurnia Baru',
                'hubungan' => 'Ibu',
                'no_telepon' => '081234567892',
            ]))
            ->assertRedirect(route('kontak-darurat.index', $pengungsi))
            ->assertSessionHas('success', 'Kontak darurat berhasil diperbarui.');

        $this->assertDatabaseHas('kontak_darurat', [
            'id' => $kontakBaru->id,
            'nama_kontak' => 'Ratih Kurnia Baru',
            'hubungan' => 'Ibu',
            'no_telepon' => '081234567892',
        ]);

        $this->actingAs($relawan)
            ->delete(route('kontak-darurat.destroy', $kontakBaru))
            ->assertRedirect(route('kontak-darurat.index', $pengungsi))
            ->assertSessionHas('success', 'Kontak darurat berhasil dihapus.');

        $this->assertDatabaseMissing('kontak_darurat', ['id' => $kontakBaru->id]);
        $this->assertDatabaseHas('kontak_darurat', ['id' => $kontakLama->id, 'nama_kontak' => 'Sari Gunawan']);
    }

    public function test_field_wajib_dan_format_nomor_telepon_divalidasi(): void
    {
        $posko = $this->posko('Posko Alpha');
        $pengungsi = Pengungsi::create($this->dataPengungsi(['posko_id' => $posko->id]));
        $relawan = $this->relawan($posko);

        $this->actingAs($relawan)
            ->from(route('kontak-darurat.index', $pengungsi))
            ->post(route('kontak-darurat.store', $pengungsi), [])
            ->assertRedirect(route('kontak-darurat.index', $pengungsi))
            ->assertSessionHasErrors([
                'nama_kontak' => 'Nama kontak wajib diisi.',
                'hubungan' => 'Hubungan wajib diisi.',
                'no_telepon' => 'Nomor telepon wajib diisi.',
            ]);

        foreach (['12345', 'abcdefghij', '12345678901234'] as $noTelepon) {
            $this->actingAs($relawan)
                ->post(route('kontak-darurat.store', $pengungsi), $this->dataKontak(['no_telepon' => $noTelepon]))
                ->assertSessionHasErrors([
                    'no_telepon' => 'Nomor telepon harus 10 sampai 13 digit angka.',
                ]);
        }

        foreach (['0812345678', '0812345678901'] as $noTeleponValid) {
            $this->actingAs($relawan)
                ->post(route('kontak-darurat.store', $pengungsi), $this->dataKontak(['no_telepon' => $noTeleponValid]))
                ->assertSessionHasNoErrors();
        }

        $this->assertDatabaseCount('kontak_darurat', 2);
    }

    public function test_relawan_posko_lain_tidak_bisa_melihat_menambah_mengubah_atau_menghapus_kontak(): void
    {
        $poskoA = $this->posko('Posko Alpha');
        $poskoB = $this->posko('Posko Beta');
        $pengungsiB = Pengungsi::create($this->dataPengungsi(['posko_id' => $poskoB->id]));
        $kontakB = KontakDarurat::create($this->dataKontak([
            'pengungsi_id' => $pengungsiB->id,
            'nama_kontak' => 'Maya Gunawan',
        ]));
        $relawanA = $this->relawan($poskoA);

        $this->actingAs($relawanA)
            ->get(route('kontak-darurat.index', $pengungsiB))
            ->assertNotFound();

        $this->actingAs($relawanA)
            ->post(route('kontak-darurat.store', $pengungsiB), $this->dataKontak())
            ->assertNotFound();

        $this->actingAs($relawanA)
            ->put(route('kontak-darurat.update', $kontakB), $this->dataKontak(['nama_kontak' => 'Nama Diubah']))
            ->assertNotFound();

        $this->actingAs($relawanA)
            ->delete(route('kontak-darurat.destroy', $kontakB))
            ->assertNotFound();

        $this->assertDatabaseHas('kontak_darurat', [
            'id' => $kontakB->id,
            'pengungsi_id' => $pengungsiB->id,
            'nama_kontak' => 'Maya Gunawan',
        ]);
        $this->assertDatabaseCount('kontak_darurat', 1);
    }

    public function test_admin_hanya_melihat_kontak_dan_ditolak_mengelola(): void
    {
        $posko = $this->posko('Posko Alpha');
        $pengungsi = Pengungsi::create($this->dataPengungsi(['posko_id' => $posko->id]));
        $kontak = KontakDarurat::create($this->dataKontak([
            'pengungsi_id' => $pengungsi->id,
            'nama_kontak' => 'Maya Gunawan',
        ]));
        $admin = $this->admin();

        $this->actingAs($admin)
            ->get(route('kontak-darurat.index', $pengungsi))
            ->assertOk()
            ->assertSee('Maya Gunawan')
            ->assertSee('tel:081234567890', false)
            ->assertDontSee('Tambah Kontak')
            ->assertDontSee('Ubah kontak Maya Gunawan')
            ->assertDontSee('Hapus kontak Maya Gunawan');

        $this->actingAs($admin)
            ->post(route('kontak-darurat.store', $pengungsi), $this->dataKontak(['nama_kontak' => 'Nama Baru']))
            ->assertForbidden();

        $this->actingAs($admin)
            ->put(route('kontak-darurat.update', $kontak), $this->dataKontak(['nama_kontak' => 'Nama Diubah']))
            ->assertForbidden();

        $this->actingAs($admin)
            ->delete(route('kontak-darurat.destroy', $kontak))
            ->assertForbidden();

        $this->assertDatabaseHas('kontak_darurat', [
            'id' => $kontak->id,
            'nama_kontak' => 'Maya Gunawan',
        ]);
        $this->assertDatabaseCount('kontak_darurat', 1);
    }

    private function posko(string $nama): Posko
    {
        return Posko::create([
            'nama_posko' => $nama,
            'alamat' => 'Jl. Uji No. 1',
            'desa_kelurahan' => 'Bojongsoang',
            'kecamatan' => 'Bojongsoang',
            'penanggung_jawab' => 'Penanggung Jawab Uji',
            'kapasitas' => 250,
        ]);
    }

    private function relawan(Posko $posko): User
    {
        return User::factory()->create([
            'role' => 'Relawan Posko',
            'posko_id' => $posko->id,
        ]);
    }

    private function admin(): User
    {
        return User::factory()->create([
            'role' => 'Admin BPBD',
            'posko_id' => null,
        ]);
    }

    private function dataPengungsi(array $override = []): array
    {
        return array_merge([
            'posko_id' => 1,
            'nama' => 'Rina Marlina',
            'jenis_kelamin' => 'Perempuan',
            'kelompok_usia' => 'Dewasa',
            'alamat_asal' => 'Kp. Cijagra RT 03/RW 07, Citeureup',
            'status' => 'Aktif',
        ], $override);
    }

    private function dataKontak(array $override = []): array
    {
        return array_merge([
            'pengungsi_id' => 1,
            'nama_kontak' => 'Maya Gunawan',
            'hubungan' => 'Saudara',
            'no_telepon' => '081234567890',
        ], $override);
    }
}
