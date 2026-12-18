<?php

namespace Tests\Feature;

use App\Models\Pengumuman;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class PengumumanTest extends TestCase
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
            'judul' => 'Banjir di Bojongsoang',
            'isi' => 'Warga diminta menjauhi bantaran sungai.',
            'kategori' => 'Peringatan',
            'tanggal_tayang' => '2026-12-03',
            'status' => 'Tayang',
        ], $override);
    }

    private function buat(array $override = []): Pengumuman
    {
        return Pengumuman::create($this->data($override));
    }

    public function test_tamu_diarahkan_ke_halaman_login(): void
    {
        $this->get(route('pengumuman.index'))
            ->assertRedirect(route('login'));
    }

    public function test_relawan_tidak_boleh_mengelola_pengumuman(): void
    {
        $this->actingAs($this->relawan())
            ->get(route('pengumuman.index'))
            ->assertForbidden();
    }

    public function test_admin_melihat_semua_status_di_halaman_index(): void
    {
        $this->buat(['judul' => 'Judul Tayang', 'status' => 'Tayang']);
        $this->buat(['judul' => 'Judul Draf', 'status' => 'Draf']);
        $this->buat(['judul' => 'Judul Arsip', 'status' => 'Arsip']);

        $this->actingAs($this->admin())
            ->get(route('pengumuman.index'))
            ->assertOk()
            ->assertSee('Judul Tayang')
            ->assertSee('Judul Draf')
            ->assertSee('Judul Arsip');
    }

    public function test_tambah_pengumuman_berhasil(): void
    {
        $this->actingAs($this->admin())
            ->post(route('pengumuman.store'), $this->data())
            ->assertRedirect(route('pengumuman.index'));

        $this->assertDatabaseHas('pengumuman', [
            'judul' => 'Banjir di Bojongsoang',
            'kategori' => 'Peringatan',
            'status' => 'Tayang',
        ]);
    }

    public function test_semua_isian_wajib_diisi(): void
    {
        $this->actingAs($this->admin())
            ->post(route('pengumuman.store'), [])
            ->assertSessionHasErrors(['judul', 'isi', 'kategori', 'tanggal_tayang', 'status']);

        $this->assertDatabaseCount('pengumuman', 0);
    }

    public function test_kategori_harus_salah_satu_dari_tiga_pilihan(): void
    {
        $this->actingAs($this->admin())
            ->post(route('pengumuman.store'), $this->data(['kategori' => 'Asing']))
            ->assertSessionHasErrors('kategori');
    }

    public function test_status_harus_draf_tayang_atau_arsip(): void
    {
        $this->actingAs($this->admin())
            ->post(route('pengumuman.store'), $this->data(['status' => 'Publik']))
            ->assertSessionHasErrors('status');
    }

    public function test_tanggal_tayang_harus_tanggal_valid(): void
    {
        $this->actingAs($this->admin())
            ->post(route('pengumuman.store'), $this->data(['tanggal_tayang' => 'bukan-tanggal']))
            ->assertSessionHasErrors('tanggal_tayang');
    }

    public function test_ubah_pengumuman_berhasil(): void
    {
        $pengumuman = $this->buat();

        $this->actingAs($this->admin())
            ->put(route('pengumuman.update', $pengumuman), $this->data([
                'judul' => 'Judul Baru',
                'kategori' => 'Bantuan',
                'status' => 'Arsip',
            ]))
            ->assertRedirect(route('pengumuman.index'));

        $this->assertDatabaseHas('pengumuman', [
            'id' => $pengumuman->id,
            'judul' => 'Judul Baru',
            'kategori' => 'Bantuan',
            'status' => 'Arsip',
        ]);
    }

    public function test_hapus_pengumuman_berhasil(): void
    {
        $pengumuman = $this->buat();

        $this->actingAs($this->admin())
            ->delete(route('pengumuman.destroy', $pengumuman))
            ->assertRedirect(route('pengumuman.index'));

        $this->assertDatabaseMissing('pengumuman', ['id' => $pengumuman->id]);
    }

    public function test_warga_tanpa_login_hanya_melihat_pengumuman_tayang(): void
    {
        $this->buat(['judul' => 'Pengumuman Tayang Satu', 'status' => 'Tayang']);
        $this->buat(['judul' => 'Pengumuman Draf Dua', 'status' => 'Draf']);
        $this->buat(['judul' => 'Pengumuman Arsip Tiga', 'status' => 'Arsip']);

        $this->get(route('pengumuman-publik.index'))
            ->assertOk()
            ->assertSee('Pengumuman Tayang Satu')
            ->assertDontSee('Pengumuman Draf Dua')
            ->assertDontSee('Pengumuman Arsip Tiga');
    }

    public function test_halaman_publik_diurutkan_dari_yang_terbaru(): void
    {
        $this->buat(['judul' => 'Pengumuman Lama', 'tanggal_tayang' => '2026-12-01']);
        $this->buat(['judul' => 'Pengumuman Baru', 'tanggal_tayang' => '2026-12-03']);

        $this->get(route('pengumuman-publik.index'))
            ->assertOk()
            ->assertSeeInOrder(['Pengumuman Baru', 'Pengumuman Lama']);
    }
}