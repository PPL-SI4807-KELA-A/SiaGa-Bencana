<?php

namespace Tests\Feature;

use App\Models\KontakLayanan;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class KontakLayananTest extends TestCase
{
    use RefreshDatabase;

    private function admin(): User
    {
        return User::factory()->create();
    }

    private function relawan(): User
    {
        return User::factory()->relawanPosko(1)->create();
    }

    private function data(array $override = []): array
    {
        return array_merge([
            'nama_instansi' => 'Ambulans Puskesmas Bojongsoang',
            'jenis_layanan' => 'Ambulans',
            'nomor_telepon' => '022-5951111',
            'desa_kelurahan' => 'Bojongsoang',
        ], $override);
    }

    private function buat(array $override = []): KontakLayanan
    {
        return KontakLayanan::create(array_merge($this->data(), ['aktif' => true], $override));
    }

    public function test_tamu_diarahkan_ke_halaman_login(): void
    {
        $this->get(route('kontak-layanan.index'))
            ->assertRedirect(route('login'));
    }

    public function test_relawan_tidak_boleh_mengelola_kontak_layanan(): void
    {
        $this->actingAs($this->relawan())
            ->get(route('kontak-layanan.index'))
            ->assertForbidden();

        $this->actingAs($this->relawan())
            ->post(route('kontak-layanan.store'), $this->data())
            ->assertForbidden();
    }

    public function test_admin_melihat_semua_kontak_di_halaman_index(): void
    {
        $this->buat(['nama_instansi' => 'Kontak Aktif Satu']);
        $this->buat(['nama_instansi' => 'Kontak Nonaktif Dua', 'aktif' => false]);

        $this->actingAs($this->admin())
            ->get(route('kontak-layanan.index'))
            ->assertOk()
            ->assertSee('Kontak Aktif Satu')
            ->assertSee('Kontak Nonaktif Dua');
    }

    public function test_tambah_kontak_layanan_berhasil_dan_aktif(): void
    {
        $this->actingAs($this->admin())
            ->post(route('kontak-layanan.store'), $this->data())
            ->assertRedirect(route('kontak-layanan.index'));

        $this->assertDatabaseHas('kontak_layanan', [
            'nama_instansi' => 'Ambulans Puskesmas Bojongsoang',
            'jenis_layanan' => 'Ambulans',
            'nomor_telepon' => '022-5951111',
            'aktif' => true,
        ]);
    }

    public function test_desa_kelurahan_boleh_kosong(): void
    {
        $this->actingAs($this->admin())
            ->post(route('kontak-layanan.store'), $this->data(['desa_kelurahan' => '']))
            ->assertRedirect(route('kontak-layanan.index'));

        $this->assertDatabaseHas('kontak_layanan', [
            'nama_instansi' => 'Ambulans Puskesmas Bojongsoang',
            'desa_kelurahan' => null,
        ]);
    }

    public function test_nama_instansi_jenis_layanan_dan_nomor_telepon_wajib_diisi(): void
    {
        $this->actingAs($this->admin())
            ->post(route('kontak-layanan.store'), [])
            ->assertSessionHasErrors(['nama_instansi', 'jenis_layanan', 'nomor_telepon']);

        $this->assertDatabaseCount('kontak_layanan', 0);
    }

    public function test_jenis_layanan_harus_salah_satu_dari_pilihan(): void
    {
        $this->actingAs($this->admin())
            ->post(route('kontak-layanan.store'), $this->data(['jenis_layanan' => 'Asing']))
            ->assertSessionHasErrors('jenis_layanan');
    }

    public function test_nomor_telepon_harus_berformat_valid(): void
    {
        $this->actingAs($this->admin())
            ->post(route('kontak-layanan.store'), $this->data(['nomor_telepon' => 'abc-xyz']))
            ->assertSessionHasErrors('nomor_telepon');
    }

    public function test_status_tidak_boleh_dikirim_saat_tambah(): void
    {
        $this->actingAs($this->admin())
            ->post(route('kontak-layanan.store'), $this->data(['aktif' => 0]))
            ->assertSessionHasErrors('aktif');
    }

    public function test_ubah_kontak_layanan_berhasil(): void
    {
        $kontak = $this->buat();

        $this->actingAs($this->admin())
            ->put(route('kontak-layanan.update', $kontak), $this->data([
                'nama_instansi' => 'Nama Baru',
                'jenis_layanan' => 'SAR',
                'aktif' => 0,
            ]))
            ->assertRedirect(route('kontak-layanan.index'));

        $this->assertDatabaseHas('kontak_layanan', [
            'id' => $kontak->id,
            'nama_instansi' => 'Nama Baru',
            'jenis_layanan' => 'SAR',
            'aktif' => false,
        ]);
    }

    public function test_hapus_kontak_layanan_berhasil(): void
    {
        $kontak = $this->buat();

        $this->actingAs($this->admin())
            ->delete(route('kontak-layanan.destroy', $kontak))
            ->assertRedirect(route('kontak-layanan.index'));

        $this->assertDatabaseMissing('kontak_layanan', ['id' => $kontak->id]);
    }

    public function test_warga_tanpa_login_hanya_melihat_kontak_aktif(): void
    {
        $this->buat(['nama_instansi' => 'Layanan Aktif Satu']);
        $this->buat(['nama_instansi' => 'Layanan Nonaktif Dua', 'aktif' => false]);

        $this->get(route('kontak-layanan-publik.index'))
            ->assertOk()
            ->assertSee('Layanan Aktif Satu')
            ->assertDontSee('Layanan Nonaktif Dua');
    }

    public function test_halaman_publik_dapat_disaring_berdasarkan_jenis_dan_desa(): void
    {
        $this->buat(['nama_instansi' => 'Ambulans Bojongsoang Satu', 'jenis_layanan' => 'Ambulans', 'desa_kelurahan' => 'Bojongsoang']);
        $this->buat(['nama_instansi' => 'Polsek Bojongsoang Dua', 'jenis_layanan' => 'Kepolisian', 'desa_kelurahan' => 'Bojongsoang']);
        $this->buat(['nama_instansi' => 'Ambulans Dayeuhkolot Tiga', 'jenis_layanan' => 'Ambulans', 'desa_kelurahan' => 'Dayeuhkolot']);

        $this->get(route('kontak-layanan-publik.index', ['jenis' => 'Ambulans']))
            ->assertOk()
            ->assertSee('Ambulans Bojongsoang Satu')
            ->assertSee('Ambulans Dayeuhkolot Tiga')
            ->assertDontSee('Polsek Bojongsoang Dua');

        $this->get(route('kontak-layanan-publik.index', ['desa' => 'Bojongsoang']))
            ->assertOk()
            ->assertSee('Ambulans Bojongsoang Satu')
            ->assertSee('Polsek Bojongsoang Dua')
            ->assertDontSee('Ambulans Dayeuhkolot Tiga');

        $this->get(route('kontak-layanan-publik.index', ['jenis' => 'Ambulans', 'desa' => 'Bojongsoang']))
            ->assertOk()
            ->assertSee('Ambulans Bojongsoang Satu')
            ->assertDontSee('Polsek Bojongsoang Dua')
            ->assertDontSee('Ambulans Dayeuhkolot Tiga');
    }
}