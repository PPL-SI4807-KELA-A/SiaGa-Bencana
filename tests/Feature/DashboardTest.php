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
            ->assertDontSee('Pengungsi Aktif di posko ini')->assertDontSee('Posko saya')
            ->assertDontSee('Perlu Ditindaklanjuti');
    }

    public function test_admin_sees_zero_for_empty_data(): void
    {
        $this->actingAs(User::factory()->create())->get(route('dasbor'))
            ->assertOk()
            ->assertSee('data-value="0"', false)
            ->assertSee('Wilayah terdampak')
            ->assertSee('Posko aktif')
            ->assertSee('Tidak ada posko yang hampir penuh.')
            ->assertSee('Tidak ada stok di bawah batas minimum.')
            ->assertSee('Tidak ada permintaan yang berstatus Diajukan.')
            ->assertSee('Tidak ada laporan yang menunggu verifikasi.');
    }

    public function test_admin_sees_nearly_full_and_full_posko_but_not_ready_posko(): void
    {
        $this->buatPosko('Posko Siap Uji', 10, 20, true);
        $this->buatPosko('Posko Hampir Penuh Uji', 16, 20, true);
        $this->buatPosko('Posko Penuh Uji', 20, 20, true);

        $response = $this->actingAs(User::factory()->create())->get(route('dasbor'));

        $response->assertOk()
            ->assertSee('Posko Hampir Penuh Uji')
            ->assertSee('Posko Penuh Uji')
            ->assertDontSee('Posko Siap Uji')
            ->assertSee('badge bg-warning text-dark', false)
            ->assertSee('badge bg-danger', false);

        $content = $response->getContent();
        $this->assertLessThan(
            strpos($content, 'Posko Hampir Penuh Uji'),
            strpos($content, 'Posko Penuh Uji'),
            'Posko dengan persentase terisi lebih tinggi harus muncul lebih dahulu.'
        );
    }

    public function test_admin_sees_low_stock_and_not_stock_above_minimum(): void
    {
        $poskoRendah = $this->buatPosko('Posko Stok Rendah', 0, 20, true);
        $poskoAman = $this->buatPosko('Posko Stok Aman', 0, 20, true);
        DB::table('stok_poskos')->insert([
            $this->stok($poskoRendah, 2, 5, 'Air untuk Posko Rendah'),
            $this->stok($poskoAman, 8, 5, 'Air untuk Posko Aman'),
        ]);

        $this->actingAs(User::factory()->create())->get(route('dasbor'))
            ->assertOk()
            ->assertSee('Posko Stok Rendah')
            ->assertSee('Air untuk Posko Rendah')
            ->assertSee('2 / 5 dus')
            ->assertDontSee('Air untuk Posko Aman');
    }

    public function test_admin_sees_submitted_requests_and_not_other_statuses(): void
    {
        DB::table('permintaan_mendesak')->insert([
            $this->permintaan('Posko Uji', 'Diajukan', 'Air Bersih Mendesak'),
            $this->permintaan('Posko Uji', 'Dipenuhi', 'Selimut Sudah Dipenuhi'),
        ]);

        $this->actingAs(User::factory()->create())->get(route('dasbor'))
            ->assertOk()
            ->assertSee('Air Bersih Mendesak')
            ->assertDontSee('Selimut Sudah Dipenuhi');
    }

    public function test_each_follow_up_list_is_limited_to_five_rows(): void
    {
        $this->buatPosko('Posko Batas Siap', 0, 100, true);
        $categoryId = $this->buatKategori('Kategori Batas Uji');

        for ($i = 1; $i <= 7; $i++) {
            $poskoId = $this->buatPosko('Posko Batas '.$i, 85, 100, true);
            DB::table('stok_poskos')->insert($this->stok($poskoId, $i, $i + 5, 'Barang Batas '.$i));
            DB::table('permintaan_mendesak')->insert(
                $this->permintaan('Posko Batas '.$i, 'Diajukan', 'Kebutuhan Batas '.$i)
            );
            DB::table('laporan_kejadian')->insert(
                $this->buatLaporan($categoryId, 'LAP-BATAS-'.$i, 'Lokasi Batas '.$i, now()->subMinutes($i))
            );
        }

        $content = $this->actingAs(User::factory()->create())
            ->get(route('dasbor'))
            ->assertOk()
            ->getContent();

        foreach ([
            'posko-hampir-penuh', 'stok-di-bawah-minimum',
            'permintaan-diajukan', 'laporan-belum-diverifikasi',
        ] as $key) {
            $this->assertSame(5, substr_count($content, 'data-list-row="'.$key.'"'), $key.' harus dibatasi lima baris.');
        }
    }

    public function test_relawan_sees_only_own_low_stock_and_submitted_requests(): void
    {
        $poskoSendiri = $this->buatPosko('Posko Relawan Saya', 1, 10, true);
        $poskoLain = $this->buatPosko('Posko Relawan Lain', 1, 10, true);
        DB::table('stok_poskos')->insert([
            $this->stok($poskoSendiri, 1, 4, 'Barang Stok Saya'),
            $this->stok($poskoLain, 1, 4, 'Barang Stok Posko Lain'),
        ]);
        DB::table('permintaan_mendesak')->insert([
            $this->permintaan('Posko Relawan Saya', 'Diajukan', 'Kebutuhan Saya'),
            $this->permintaan('Posko Relawan Lain', 'Diajukan', 'Kebutuhan Posko Lain'),
        ]);
        $relawan = User::factory()->relawanPosko($poskoSendiri)->create();

        $this->actingAs($relawan)->get(route('dasbor'))
            ->assertOk()
            ->assertSee('Barang Stok Saya')
            ->assertSee('Kebutuhan Saya')
            ->assertDontSee('Barang Stok Posko Lain')
            ->assertDontSee('Kebutuhan Posko Lain')
            ->assertSee('href="'.route('stok-posko.index').'"', false)
            ->assertSee('href="'.route('admin.permintaan-mendesak.index').'"', false);
    }

    public function test_admin_sees_only_reports_without_a_verification_record(): void
    {
        $kategoriBelum = $this->buatKategori('Banjir Belum Dicek');
        $kategoriSudah = $this->buatKategori('Gempa Sudah Dicek');
        $laporanBelumId = DB::table('laporan_kejadian')->insertGetId(
            $this->buatLaporan($kategoriBelum, 'LAP-BELUM-CEK', 'Lokasi Belum Dicek', now())
        );
        DB::table('laporan_kejadian')->insert(
            $this->buatLaporan($kategoriSudah, 'LAP-SUDAH-CEK', 'Lokasi Sudah Dicek', now()->subMinute())
        );
        DB::table('verifikasi_laporan')->insert([
            'laporan_kejadian_id' => DB::table('laporan_kejadian')->where('kode_pelacakan', 'LAP-SUDAH-CEK')->value('id'),
            'user_id' => null,
            'hasil' => 'Terverifikasi',
            'prioritas' => 'Sedang',
            'alasan' => null,
            'catatan_internal' => null,
            'created_at' => now(),
            'updated_at' => now(),
        ]);

        $this->assertNotNull($laporanBelumId);

        $this->actingAs(User::factory()->create())->get(route('dasbor'))
            ->assertOk()
            ->assertSee('Banjir Belum Dicek')
            ->assertSee('Lokasi Belum Dicek')
            ->assertDontSee('Gempa Sudah Dicek')
            ->assertDontSee('Lokasi Sudah Dicek');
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

    private function stok(int $poskoId, int $jumlah, int $minimum, string $namaBarang = 'Air Mineral'): array
    {
        return [
            'posko_id' => $poskoId, 'nama_posko' => 'Posko Uji', 'kode_barang' => uniqid('UJI', true),
            'nama_barang' => $namaBarang, 'kategori' => 'Konsumsi', 'satuan' => 'dus',
            'jumlah_stok' => $jumlah, 'batas_minimum' => $minimum,
            'created_at' => now(), 'updated_at' => now(),
        ];
    }

    private function permintaan(string $posko, string $status, string $jenisKebutuhan = 'Air Bersih'): array
    {
        return [
            'kode_pelacakan' => 'REQ'.Str::upper(Str::random(9)), 'jenis_kebutuhan' => $jenisKebutuhan,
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

    private function buatKategori(string $nama): int
    {
        return DB::table('kategori_bencana')->insertGetId([
            'nama' => $nama,
            'keterangan' => 'Kategori untuk pengujian',
            'aktif' => true,
            'created_at' => now(),
            'updated_at' => now(),
        ]);
    }

    private function buatLaporan(int $kategoriId, string $kode, string $lokasi, mixed $createdAt): array
    {
        return [
            'kode_pelacakan' => $kode,
            'kategori_bencana_id' => $kategoriId,
            'waktu_kejadian' => $createdAt,
            'lokasi' => $lokasi,
            'desa_kelurahan' => 'Desa Pengujian',
            'deskripsi' => 'Laporan pengujian dashboard',
            'kontak_pelapor' => '0812345678',
            'created_at' => $createdAt,
            'updated_at' => $createdAt,
        ];
    }
}
