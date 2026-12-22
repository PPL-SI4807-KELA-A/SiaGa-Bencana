<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class MenuAktifTest extends TestCase
{
    use RefreshDatabase;

    /**
     * Mengambil href semua link menu yang sedang aktif di sidebar atau navbar publik.
     */
    private function hrefMenuAktif(string $html): array
    {
        preg_match_all(
            '/<a\s+href="([^"]*)"\s+class="(?:nav-item-link|guest-nav-link)\s+active"/',
            $html,
            $cocok
        );

        return $cocok[1];
    }

    private function assertMenuAktif(string $html, string $routeMenu): void
    {
        $this->assertSame([route($routeMenu)], $this->hrefMenuAktif($html));
    }

    public function test_admin_menu_aktif_sesuai_halaman(): void
    {
        $admin = User::factory()->create();

        $halaman = [
            'barang.index' => 'barang.index',
            'barang.create' => 'barang.index',
            'admin.permintaan-mendesak.index' => 'admin.permintaan-mendesak.index',
            'tindak-lanjut-permintaan.index' => 'tindak-lanjut-permintaan.index',
        ];

        foreach ($halaman as $routeHalaman => $routeMenu) {
            $html = $this->actingAs($admin)->get(route($routeHalaman))->assertOk()->getContent();

            $this->assertMenuAktif($html, $routeMenu);
        }
    }

    public function test_relawan_menu_aktif_sesuai_halaman(): void
    {
        $relawan = User::factory()->relawanPosko(1)->create();

        $halaman = [
            'admin.permintaan-mendesak.index' => 'admin.permintaan-mendesak.index',
            'tindak-lanjut-permintaan.index' => 'tindak-lanjut-permintaan.index',
        ];

        foreach ($halaman as $routeHalaman => $routeMenu) {
            $html = $this->actingAs($relawan)->get(route($routeHalaman))->assertOk()->getContent();

            $this->assertMenuAktif($html, $routeMenu);
        }
    }

    public function test_tamu_menu_navbar_aktif_sesuai_halaman(): void
    {
        $halaman = [
            'laporan-kejadian.publik.create' => 'laporan-kejadian.publik.create',
            'laporan-kejadian.publik.cek' => 'laporan-kejadian.publik.cek',
            'permintaan-mendesak.create' => 'permintaan-mendesak.create',
            'permintaan-mendesak.lacak' => 'permintaan-mendesak.lacak',
        ];

        foreach ($halaman as $routeHalaman => $routeMenu) {
            $html = $this->get(route($routeHalaman))->assertOk()->getContent();

            $this->assertMenuAktif($html, $routeMenu);
        }
    }
}
