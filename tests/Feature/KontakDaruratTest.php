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
