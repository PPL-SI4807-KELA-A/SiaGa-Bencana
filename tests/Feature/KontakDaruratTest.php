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

    public function test_tamu_diarahkan_ke_login(): void
    {
        $pengungsi = Pengungsi::create($this->dataPengungsi(['posko_id' => $this->posko('Posko Alpha')->id]));

        $this->get(route('kontak-darurat.index', $pengungsi))
            ->assertRedirect(route('login'));
    }

    public function test_relawan_melihat_kontak_pengungsi_di_poskonya(): void
    {
        $posko = $this->posko('Posko Alpha');
        $pengungsi = Pengungsi::create($this->dataPengungsi([
            'posko_id' => $posko->id,
            'nama' => 'Hendra Gunawan',
        ]));
        KontakDarurat::create($this->dataKontak([
            'pengungsi_id' => $pengungsi->id,
            'nama_kontak' => 'Maya Gunawan',
            'no_telepon' => '081234567890',
        ]));

        $this->actingAs($this->relawan($posko))
            ->get(route('kontak-darurat.index', $pengungsi))
            ->assertOk()
            ->assertSee('Hendra Gunawan')
            ->assertSee('Maya Gunawan')
            ->assertSee('081234567890')
            ->assertSee('Tambah Kontak');
    }

    public function test_relawan_tidak_bisa_melihat_kontak_pengungsi_posko_lain(): void
    {
        $poskoA = $this->posko('Posko Alpha');
        $poskoB = $this->posko('Posko Beta');
        $pengungsiB = Pengungsi::create($this->dataPengungsi(['posko_id' => $poskoB->id]));
        KontakDarurat::create($this->dataKontak([
            'pengungsi_id' => $pengungsiB->id,
            'nama_kontak' => 'Maya Gunawan',
        ]));

        $this->actingAs($this->relawan($poskoA))
            ->get(route('kontak-darurat.index', $pengungsiB))
            ->assertNotFound();
    }

    public function test_admin_hanya_melihat_kontak_tanpa_tombol_kelola(): void
    {
        $posko = $this->posko('Posko Alpha');
        $pengungsi = Pengungsi::create($this->dataPengungsi([
            'posko_id' => $posko->id,
            'nama' => 'Hendra Gunawan',
        ]));
        KontakDarurat::create($this->dataKontak([
            'pengungsi_id' => $pengungsi->id,
            'nama_kontak' => 'Maya Gunawan',
        ]));

        $this->actingAs($this->admin())
            ->get(route('kontak-darurat.index', $pengungsi))
            ->assertOk()
            ->assertSee('Hendra Gunawan')
            ->assertSee('Maya Gunawan')
            ->assertDontSee('Tambah Kontak');
    }

    public function test_kontak_valid_disimpan_dengan_nama_di_trim(): void
    {
        $posko = $this->posko('Posko Alpha');
        $pengungsi = Pengungsi::create($this->dataPengungsi(['posko_id' => $posko->id]));

        $this->actingAs($this->relawan($posko))
            ->post(route('kontak-darurat.store', $pengungsi), $this->dataKontak([
                'nama_kontak' => '  Maya Gunawan  ',
            ]))
            ->assertRedirect(route('kontak-darurat.index', $pengungsi))
            ->assertSessionHas('success', 'Kontak darurat berhasil ditambahkan.');

        $this->assertDatabaseHas('kontak_darurat', [
            'pengungsi_id' => $pengungsi->id,
            'nama_kontak' => 'Maya Gunawan',
        ]);
    }

    public function test_nama_hubungan_dan_nomor_telepon_wajib_diisi(): void
    {
        $posko = $this->posko('Posko Alpha');
        $pengungsi = Pengungsi::create($this->dataPengungsi(['posko_id' => $posko->id]));

        $this->actingAs($this->relawan($posko))
            ->from(route('kontak-darurat.index', $pengungsi))
            ->post(route('kontak-darurat.store', $pengungsi), [])
            ->assertRedirect(route('kontak-darurat.index', $pengungsi))
            ->assertSessionHasErrors(['nama_kontak', 'hubungan', 'no_telepon']);

        $this->assertDatabaseCount('kontak_darurat', 0);
    }

    public function test_nomor_telepon_harus_berisi_10_sampai_13_digit_angka(): void
    {
        $posko = $this->posko('Posko Alpha');
        $pengungsi = Pengungsi::create($this->dataPengungsi(['posko_id' => $posko->id]));
        $relawan = $this->relawan($posko);

        foreach (['123456789', '12345678901234', '0812-3456-789', '+6281234567890'] as $noTelepon) {
            $this->actingAs($relawan)
                ->post(route('kontak-darurat.store', $pengungsi), $this->dataKontak(['no_telepon' => $noTelepon]))
                ->assertSessionHasErrors('no_telepon');
        }

        $this->actingAs($relawan)
            ->post(route('kontak-darurat.store', $pengungsi), $this->dataKontak(['no_telepon' => '0812345678']))
            ->assertSessionHasNoErrors();

        $this->actingAs($relawan)
            ->post(route('kontak-darurat.store', $pengungsi), $this->dataKontak(['no_telepon' => '0812345678901']))
            ->assertSessionHasNoErrors();
    }

    public function test_kontak_berhasil_diubah(): void
    {
        $posko = $this->posko('Posko Alpha');
        $pengungsi = Pengungsi::create($this->dataPengungsi(['posko_id' => $posko->id]));
        $kontak = KontakDarurat::create($this->dataKontak(['pengungsi_id' => $pengungsi->id]));

        $this->actingAs($this->relawan($posko))
            ->put(route('kontak-darurat.update', $kontak), $this->dataKontak([
                'nama_kontak' => 'Maya Gunawan Baru',
                'hubungan' => 'Ibu',
                'no_telepon' => '081234567891',
            ]))
            ->assertRedirect(route('kontak-darurat.index', $pengungsi))
            ->assertSessionHas('success', 'Kontak darurat berhasil diperbarui.');

        $this->assertDatabaseHas('kontak_darurat', [
            'id' => $kontak->id,
            'nama_kontak' => 'Maya Gunawan Baru',
            'hubungan' => 'Ibu',
            'no_telepon' => '081234567891',
        ]);
    }

    public function test_kontak_berhasil_dihapus(): void
    {
        $posko = $this->posko('Posko Alpha');
        $pengungsi = Pengungsi::create($this->dataPengungsi(['posko_id' => $posko->id]));
        $kontak = KontakDarurat::create($this->dataKontak(['pengungsi_id' => $pengungsi->id]));

        $this->actingAs($this->relawan($posko))
            ->delete(route('kontak-darurat.destroy', $kontak))
            ->assertRedirect(route('kontak-darurat.index', $pengungsi))
            ->assertSessionHas('success', 'Kontak darurat berhasil dihapus.');

        $this->assertDatabaseMissing('kontak_darurat', ['id' => $kontak->id]);
    }

    public function test_relawan_posko_lain_tidak_bisa_menambah_mengubah_atau_menghapus_kontak(): void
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

    public function test_admin_tidak_boleh_menambah_mengubah_atau_menghapus_kontak(): void
    {
        $posko = $this->posko('Posko Alpha');
        $pengungsi = Pengungsi::create($this->dataPengungsi(['posko_id' => $posko->id]));
        $kontak = KontakDarurat::create($this->dataKontak([
            'pengungsi_id' => $pengungsi->id,
            'nama_kontak' => 'Maya Gunawan',
        ]));
        $admin = $this->admin();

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
