<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Tests\TestCase;

class DashboardTest extends TestCase
{
    use RefreshDatabase;

    public function test_guest_is_redirected_to_login(): void
    {
        $this->get(route('dasbor'))->assertRedirect(route('login'));
    }

    public function test_admin_sees_dashboard_counts_from_sprint_one_data(): void
    {
        Carbon::setTestNow('2026-11-29 12:00:00');
        $this->isiDataDasbor();

        $this->actingAs(User::factory()->create())->get(route('dasbor'))
            ->assertOk()
            ->assertSee('Wilayah terdampak')
            ->assertSee('Posko aktif')
            ->assertSee('Pengungsi Aktif')
            ->assertSee('Permintaan Diajukan')
            ->assertSee('Stok menipis')
            ->assertSee('Laporan kejadian 7 hari terakhir')
            ->assertSee('Siap: 1')->assertSee('Hampir Penuh: 1')->assertSee('Penuh: 0')->assertSee('Tidak Beroperasi: 0')
            ->assertSee('Total semua laporan: 2')
            ->assertSee('Data terkini per 29/11/2026 12:00')
            ->assertSee('data-metric="wilayah-terdampak" data-value="2"', false)
            ->assertSee('data-metric="posko-aktif" data-value="2"', false)
            ->assertSee('data-metric="pengungsi-aktif" data-value="1"', false)
            ->assertSee('data-metric="permintaan-diajukan" data-value="1"', false)
            ->assertSee('data-metric="stok-menipis" data-value="1"', false)
            ->assertSee('data-metric="laporan-kejadian-7-hari-terakhir" data-value="1"', false);

        Carbon::setTestNow();
    }

    public function test_admin_does_not_see_old_dashboard_examples(): void
    {
        $this->actingAs(User::factory()->create())->get(route('dasbor'))
            ->assertOk()->assertDontSee('145 Orang')->assertDontSee('Lembang')->assertDontSee('Status Sprint 1');
    }

    public function test_relawan_sees_only_own_posko_counts_and_name(): void
    {
        $poskoSendiri = $this->buatPosko('Posko Bojongsoang', 2, 10, true);
        $this->buatPosko('Posko Dayeuhkolot', 7, 20, true);
        DB::table('pengungsi')->insert([
            $this->pengungsi($poskoSendiri, 'Aktif'),
            $this->pengungsi(2, 'Aktif'),
        ]);
        DB::table('stok_poskos')->insert([
            $this->stok($poskoSendiri, 2, 3),
            $this->stok(2, 1, 0),
        ]);
        DB::table('permintaan_mendesak')->insert([
            $this->permintaan('Posko Bojongsoang', 'Diajukan'),
            $this->permintaan('Posko Dayeuhkolot', 'Diajukan'),
        ]);
        $relawan = User::factory()->relawanPosko($poskoSendiri)->create();

        $this->actingAs($relawan)->get(route('dasbor'))
            ->assertOk()->assertSee('Posko Bojongsoang')->assertDontSee('Posko Dayeuhkolot')
            ->assertSee('2 dari 10 orang terisi')
            ->assertSee('data-metric="pengungsi-aktif-di-posko-ini" data-value="1"', false)
            ->assertSee('data-metric="stok-menipis-di-posko-ini" data-value="1"', false)
            ->assertSee('data-metric="permintaan-diajukan-untuk-posko-ini" data-value="1"', false);
    }

    public function test_relawan_without_posko_sees_help_message_without_cards(): void
    {
        $relawan = User::factory()->relawanPosko(null)->create();

        $this->actingAs($relawan)->get(route('dasbor'))
            ->assertOk()->assertSee('Akun Anda belum terhubung ke posko. Hubungi Admin BPBD.')
            ->assertDontSee('Pengungsi Aktif di posko ini')->assertDontSee('Posko saya');
    }

    public function test_admin_sees_zero_for_empty_data(): void
    {
        $this->actingAs(User::factory()->create())->get(route('dasbor'))
            ->assertOk()->assertSee('data-value="0"', false)->assertSee('Wilayah terdampak')->assertSee('Posko aktif');
    }

    private function isiDataDasbor(): void
    {
        $this->buatPosko('Posko Siap', 0, 20, true);
        $this->buatPosko('Posko Hampir Penuh', 16, 20, true);
        $this->buatPosko('Posko Nonaktif', 0, 20, false);

        DB::table('wilayah_terdampak')->insert([
            ['desa_kelurahan' => 'Desa Siaga', 'kecamatan' => 'Bojongsoang', 'tanggal_kejadian' => '2026-11-28', 'jumlah_kk_terdampak' => 10, 'status_penanganan' => 'Siaga', 'created_at' => now(), 'updated_at' => now()],
            ['desa_kelurahan' => 'Desa Tanggap', 'kecamatan' => 'Dayeuhkolot', 'tanggal_kejadian' => '2026-11-28', 'jumlah_kk_terdampak' => 12, 'status_penanganan' => 'Tanggap Darurat', 'created_at' => now(), 'updated_at' => now()],
            ['desa_kelurahan' => 'Desa Pulih', 'kecamatan' => 'Bojongsoang', 'tanggal_kejadian' => '2026-11-27', 'jumlah_kk_terdampak' => 5, 'status_penanganan' => 'Pemulihan', 'created_at' => now(), 'updated_at' => now()],
        ]);
        DB::table('pengungsi')->insert([
            $this->pengungsi(1, 'Aktif'),
            $this->pengungsi(1, 'Kembali ke Rumah'),
        ]);
        DB::table('stok_poskos')->insert([
            $this->stok(1, 2, 3),
            $this->stok(2, 5, 2),
        ]);
        DB::table('permintaan_mendesak')->insert([
            $this->permintaan('Posko Siap', 'Diajukan'),
            $this->permintaan('Posko Siap', 'Dipenuhi'),
        ]);
        DB::table('laporan_kejadian')->insert([
            $this->laporan('2026-11-28 08:00:00'),
            $this->laporan('2026-11-10 08:00:00'),
        ]);
    }

    private function buatPosko(string $nama, int $terisi, int $kapasitas, bool $aktif): int
    {
        return DB::table('posko')->insertGetId([
            'nama_posko' => $nama,
            'alamat' => 'Jalan Uji',
            'desa_kelurahan' => 'Desa Uji',
            'kecamatan' => 'Bojongsoang',
            'penanggung_jawab' => 'Petugas Uji',
            'kapasitas' => $kapasitas,
            'jumlah_terisi' => $terisi,
            'status_operasional' => 'Beroperasi',
            'is_aktif' => $aktif,
            'created_at' => now(),
            'updated_at' => now(),
        ]);
    }

    private function pengungsi(int $poskoId, string $status): array
    {
        return [
            'posko_id' => $poskoId, 'nama' => 'Warga Uji', 'jenis_kelamin' => 'Perempuan',
            'kelompok_usia' => 'Dewasa', 'alamat_asal' => 'Alamat Uji', 'status' => $status,
            'created_at' => now(), 'updated_at' => now(),
        ];
    }

    private function stok(int $poskoId, int $jumlah, int $minimum): array
    {
        return [
            'posko_id' => $poskoId, 'nama_posko' => 'Posko Uji', 'kode_barang' => uniqid('UJI', true),
            'nama_barang' => 'Air Mineral', 'kategori' => 'Konsumsi', 'satuan' => 'dus',
            'jumlah_stok' => $jumlah, 'batas_minimum' => $minimum,
            'created_at' => now(), 'updated_at' => now(),
        ];
    }

    private function permintaan(string $posko, string $status): array
    {
        return [
            'kode_pelacakan' => 'REQ'.Str::upper(Str::random(9)), 'jenis_kebutuhan' => 'Air Bersih',
            'perkiraan_jumlah' => 10, 'lokasi' => 'Lokasi Uji', 'nomor_kontak' => '0812345678',
            'posko' => $posko, 'status' => $status, 'created_at' => now(), 'updated_at' => now(),
        ];
    }

    private function laporan(string $createdAt): array
    {
        return [
            'kode_pelacakan' => 'LAP'.Str::upper(Str::random(9)), 'kategori_bencana_id' => 1,
            'waktu_kejadian' => $createdAt, 'lokasi' => 'Lokasi Uji', 'desa_kelurahan' => 'Desa Uji',
            'deskripsi' => 'Laporan untuk test', 'kontak_pelapor' => '0812345678',
            'created_at' => $createdAt, 'updated_at' => $createdAt,
        ];
    }
}
