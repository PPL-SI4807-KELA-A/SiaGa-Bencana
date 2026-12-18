<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class LayoutBersamaTest extends TestCase
{
    use RefreshDatabase;

    public function test_relawan_tidak_melihat_menu_admin(): void
    {
        $this->actingAs(User::factory()->relawanPosko(1)->create())
            ->get(route('dasbor'))
            ->assertOk()
            ->assertDontSee(route('barang.index'))
            ->assertDontSee(route('kategori-bencana.index'))
            ->assertSee(route('stok-posko.index'));
    }

    public function test_admin_melihat_menu_admin(): void
    {
        $this->actingAs(User::factory()->create())
            ->get(route('dasbor'))
            ->assertOk()
            ->assertSee(route('barang.index'))
            ->assertSee(route('kategori-bencana.index'));
    }

    public function test_relawan_ke_halaman_admin_mendapat_403_dengan_tombol_kembali_ke_dasbor(): void
{
    $this->actingAs(User::factory()->relawanPosko(1)->create())
        ->get(route('barang.index'))
        ->assertForbidden()
        ->assertSee('Kembali ke Dasbor')
        ->assertSee(route('dasbor'), false);
}

    public function test_tamu_tidak_melihat_label_admin_bpbd(): void
    {
        $this->get(route('posko.publik'))
            ->assertOk()
            ->assertDontSee('Admin BPBD');
    }

    public function test_judul_tab_dasbor(): void
    {
        $this->actingAs(User::factory()->create())
            ->get(route('dasbor'))
            ->assertSee('<title>Dasbor - SiaGa Bencana</title>', false);
    }

    public function test_admin_tidak_melihat_menu_penerimaan_dan_distribusi_menuju_rekap(): void
    {
        $this->actingAs(User::factory()->create())
            ->get(route('dasbor'))
            ->assertOk()
            ->assertDontSee(route('penerimaan-logistik.index'))
            ->assertSee(route('admin.distribusi-bantuan.index'))
            ->assertSee(route('tindak-lanjut-permintaan.index'));
    }

    public function test_relawan_melihat_menu_penerimaan_distribusi_dan_tidak_melihat_menu_admin(): void
    {
        $this->actingAs(User::factory()->relawanPosko(1)->create())
            ->get(route('dasbor'))
            ->assertOk()
            ->assertSee(route('penerimaan-logistik.index'))
            ->assertSee(route('distribusi-bantuan.index'))
            ->assertSee(route('tindak-lanjut-permintaan.index'))
            ->assertDontSee(route('admin.distribusi-bantuan.index'))
            ->assertDontSee(route('wilayah-terdampak.index'))
            ->assertDontSee(route('posko.index'))
            ->assertDontSee(route('pengumuman.index'))
            ->assertDontSee(route('kontak-layanan.index'));
    }

    public function test_menu_yang_tampil_untuk_tiap_peran_tidak_menghasilkan_403(): void
    {
        $admin = User::factory()->create();
        $relawan = User::factory()->relawanPosko(1)->create();

        $this->actingAs($admin)->get(route('admin.distribusi-bantuan.index'))->assertOk();
        $this->actingAs($admin)->get(route('tindak-lanjut-permintaan.index'))->assertOk();
        $this->actingAs($relawan)->get(route('penerimaan-logistik.index'))->assertOk();
        $this->actingAs($relawan)->get(route('distribusi-bantuan.index'))->assertOk();
        $this->actingAs($relawan)->get(route('tindak-lanjut-permintaan.index'))->assertOk();
    }
}