<?php

namespace App\Http\Controllers;

use App\Models\Posko;
use Illuminate\Contracts\View\View;
use Illuminate\Database\Query\Builder;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Route;
use Illuminate\Support\Facades\Schema;

class DashboardController extends Controller
{
    public function __invoke(): View
    {
        $user = Auth::user();
        $admin = $user->isAdminBpbd();
        $posko = null;

        if (! $admin && $user->posko_id && Schema::hasTable('posko')) {
            $posko = Posko::query()->withCount('pengungsiAktif as terisi_aktif')->find($user->posko_id);
        }

        if (! $admin && ! $posko) {
            return view('dashboard', [
                'admin' => false,
                'kartu' => [],
                'daftarTindakLanjut' => [],
                'poskoTidakTerhubung' => true,
                'waktuData' => now()->format('d/m/Y H:i'),
            ]);
        }

        return view('dashboard', [
            'admin' => $admin,
            'kartu' => $admin ? $this->kartuAdmin() : $this->kartuRelawan($posko),
            'daftarTindakLanjut' => $admin
                ? $this->daftarAdmin()
                : $this->daftarRelawan($posko),
            'poskoTidakTerhubung' => false,
            'waktuData' => now()->format('d/m/Y H:i'),
        ]);
    }

    private function kartuAdmin(): array
    {
        $poskoAktif = [];
        if (Schema::hasTable('posko')) {
            $poskoAktif = Posko::query()->withCount('pengungsiAktif as terisi_aktif')->where('is_aktif', true)->get();
        }

        $rincianKesiapan = collect(Posko::STATUS_KESIAPAN)
            ->mapWithKeys(fn (string $status) => [$status => $poskoAktif
                ? $poskoAktif->filter(fn (Posko $posko) => $posko->status_kesiapan === $status)->count()
                : 0])
            ->all();

        $laporanTerkini = $this->countIfTable('laporan_kejadian', fn (Builder $query) => $query
            ->where('created_at', '>=', now()->subDays(7))
            ->where('created_at', '<=', now()));

        return [
            $this->kartu('Wilayah terdampak', $this->countIfTable('wilayah_terdampak', fn (Builder $query) => $query->where('status_penanganan', '!=', 'Pemulihan')), 'Belum memasuki pemulihan', 'wilayah-terdampak.index'),
            $this->kartu('Posko aktif', $this->angkaTabel('posko', count($poskoAktif)), 'Status kesiapan', 'posko.index', $rincianKesiapan),
            $this->kartu('Pengungsi Aktif', $this->countIfTable('pengungsi', fn (Builder $query) => $query->where('status', 'Aktif')), 'Pengungsi berstatus aktif', 'pengungsi.index'),
            $this->kartu('Permintaan Diajukan', $this->countIfTable('permintaan_mendesak', fn (Builder $query) => $query->where('status', 'Diajukan')), 'Permintaan menunggu tindak lanjut', 'admin.permintaan-mendesak.index'),
            $this->kartu('Stok menipis', $this->countIfTable('stok_poskos', fn (Builder $query) => $query->whereColumn('jumlah_stok', '<=', 'batas_minimum')), 'Jumlah stok di bawah atau sama dengan batas minimum', 'stok-posko.index'),
            $this->kartu('Laporan kejadian 7 hari terakhir', $laporanTerkini, 'Total semua laporan: '.$this->countIfTable('laporan_kejadian'), 'laporan-kejadian.index'),
        ];
    }

    private function kartuRelawan(Posko $posko): array
    {
        $poskoId = $posko->id;
        $namaPosko = $posko->nama_posko;

        return [
            $this->kartu('Posko saya', $posko->nama_posko, $posko->terisi_aktif.' dari '.$posko->kapasitas.' orang terisi', null, [], [
                'status' => $posko->status_kesiapan,
                'warna' => Posko::WARNA_STATUS_KESIAPAN[$posko->status_kesiapan] ?? 'bg-secondary',
            ]),
            $this->kartu('Pengungsi Aktif di posko ini', $this->countIfTable('pengungsi', fn (Builder $query) => $query
                ->where('posko_id', $poskoId)->where('status', 'Aktif')), 'Pengungsi berstatus aktif', 'pengungsi.index'),
            $this->kartu('Stok menipis di posko ini', $this->countIfTable('stok_poskos', fn (Builder $query) => $query
                ->where('posko_id', $poskoId)->whereColumn('jumlah_stok', '<=', 'batas_minimum')), 'Jumlah stok di bawah atau sama dengan batas minimum', 'stok-posko.index'),
            $this->kartu('Permintaan Diajukan untuk posko ini', $this->countIfTable('permintaan_mendesak', fn (Builder $query) => $query
                ->where('posko', $namaPosko)->where('status', 'Diajukan')), 'Permintaan menunggu tindak lanjut', 'admin.permintaan-mendesak.index'),
        ];
    }

    private function daftarAdmin(): array
    {
        $poskoTersedia = Schema::hasTable('posko');
        $poskoHampirPenuh = $poskoTersedia
            // Dibungkus subquery karena PostgreSQL tidak menerima alias withCount di WHERE.
            ? Posko::query()
                ->fromSub(
                    Posko::query()
                        ->withCount('pengungsiAktif as terisi_aktif')
                        ->where('is_aktif', true)
                        ->where('status_operasional', 'Beroperasi')
                        ->where('kapasitas', '>', 0),
                    'posko'
                )
                ->whereRaw('terisi_aktif * 100 >= 80 * kapasitas')
                ->orderByRaw('(terisi_aktif * 1.0) / NULLIF(kapasitas, 0) DESC')
                ->limit(5)
                ->get(['nama_posko', 'terisi_aktif', 'kapasitas', 'status_operasional'])
                ->map(fn (Posko $posko): array => [
                    'cells' => [
                        ['text' => $posko->nama_posko],
                        ['text' => $posko->terisi_aktif.' / '.$posko->kapasitas],
                        [
                            'text' => $posko->status_kesiapan,
                            'badge' => Posko::WARNA_STATUS_KESIAPAN[$posko->status_kesiapan],
                        ],
                    ],
                ])->all()
            : [];

        $stokTersedia = Schema::hasTable('stok_poskos') && Schema::hasTable('posko');
        $stokMenipis = $stokTersedia
            ? DB::table('stok_poskos as stok')
                ->join('posko', 'posko.id', '=', 'stok.posko_id')
                ->whereColumn('stok.jumlah_stok', '<=', 'stok.batas_minimum')
                ->orderByRaw('((stok.jumlah_stok + 0.0) - stok.batas_minimum) ASC')
                ->limit(5)
                ->get([
                    'posko.nama_posko', 'stok.nama_barang', 'stok.jumlah_stok',
                    'stok.batas_minimum', 'stok.satuan',
                ])
                ->map(fn (object $stok): array => [
                    'cells' => [
                        ['text' => $stok->nama_posko],
                        ['text' => $stok->nama_barang],
                        ['text' => $stok->jumlah_stok.' / '.$stok->batas_minimum.' '.$stok->satuan],
                    ],
                ])->all()
            : [];

        $permintaanTersedia = Schema::hasTable('permintaan_mendesak');
        $permintaanDiajukan = $permintaanTersedia
            ? DB::table('permintaan_mendesak')
                ->where('status', 'Diajukan')
                ->orderByDesc('created_at')
                ->limit(5)
                ->get(['posko', 'jenis_kebutuhan', 'created_at'])
                ->map(fn (object $permintaan): array => [
                    'cells' => [
                        ['text' => $permintaan->posko ?: 'Posko belum ditentukan'],
                        ['text' => $permintaan->jenis_kebutuhan],
                        ['text' => Carbon::parse($permintaan->created_at)->format('d/m/Y H:i')],
                    ],
                ])->all()
            : [];

        $laporanTersedia = Schema::hasTable('laporan_kejadian')
            && Schema::hasTable('verifikasi_laporan')
            && Schema::hasTable('kategori_bencana');
        $laporanBelumDiverifikasi = $laporanTersedia
            ? DB::table('laporan_kejadian as laporan')
                ->join('kategori_bencana', 'kategori_bencana.id', '=', 'laporan.kategori_bencana_id')
                ->leftJoin('verifikasi_laporan', 'verifikasi_laporan.laporan_kejadian_id', '=', 'laporan.id')
                ->whereNull('verifikasi_laporan.id')
                ->orderByDesc('laporan.created_at')
                ->limit(5)
                ->get(['kategori_bencana.nama as kategori', 'laporan.lokasi', 'laporan.created_at'])
                ->map(fn (object $laporan): array => [
                    'cells' => [
                        ['text' => $laporan->kategori],
                        ['text' => $laporan->lokasi],
                        ['text' => Carbon::parse($laporan->created_at)->format('d/m/Y H:i')],
                    ],
                ])->all()
            : [];

        return [
            $this->daftar(
                'posko-hampir-penuh', 'Posko Hampir Penuh atau Penuh',
                ['Posko', 'Terisi / Kapasitas', 'Status'], $poskoTersedia,
                $poskoHampirPenuh, 'Tidak ada posko yang hampir penuh.', 'posko.index', true,
            ),
            $this->daftar(
                'stok-di-bawah-minimum', 'Stok di Bawah Batas Minimum',
                ['Posko', 'Barang', 'Stok / Minimum'], $stokTersedia,
                $stokMenipis, 'Tidak ada stok di bawah batas minimum.', 'stok-posko.index', true,
            ),
            $this->daftar(
                'permintaan-diajukan', 'Permintaan Mendesak Diajukan',
                ['Posko', 'Kebutuhan', 'Waktu Diajukan'], $permintaanTersedia,
                $permintaanDiajukan, 'Tidak ada permintaan yang berstatus Diajukan.', 'admin.permintaan-mendesak.index', true,
            ),
            $this->daftar(
                'laporan-belum-diverifikasi', 'Laporan Belum Diverifikasi',
                ['Kategori', 'Lokasi', 'Waktu Lapor'], $laporanTersedia,
                $laporanBelumDiverifikasi, 'Tidak ada laporan yang menunggu verifikasi.', 'laporan-kejadian.index', true,
            ),
        ];
    }

    private function daftarRelawan(Posko $posko): array
    {
        $stokTersedia = Schema::hasTable('stok_poskos') && Schema::hasTable('posko');
        $stokMenipis = $stokTersedia
            ? DB::table('stok_poskos as stok')
                ->join('posko', 'posko.id', '=', 'stok.posko_id')
                ->where('stok.posko_id', $posko->id)
                ->whereColumn('stok.jumlah_stok', '<=', 'stok.batas_minimum')
                ->orderByRaw('((stok.jumlah_stok + 0.0) - stok.batas_minimum) ASC')
                ->limit(5)
                ->get([
                    'posko.nama_posko', 'stok.nama_barang', 'stok.jumlah_stok',
                    'stok.batas_minimum', 'stok.satuan',
                ])
                ->map(fn (object $stok): array => [
                    'cells' => [
                        ['text' => $stok->nama_posko],
                        ['text' => $stok->nama_barang],
                        ['text' => $stok->jumlah_stok.' / '.$stok->batas_minimum.' '.$stok->satuan],
                    ],
                ])->all()
            : [];

        $permintaanTersedia = Schema::hasTable('permintaan_mendesak');
        $permintaanDiajukan = $permintaanTersedia
            ? DB::table('permintaan_mendesak')
                ->where('posko', $posko->nama_posko)
                ->where('status', 'Diajukan')
                ->orderByDesc('created_at')
                ->limit(5)
                ->get(['posko', 'jenis_kebutuhan', 'created_at'])
                ->map(fn (object $permintaan): array => [
                    'cells' => [
                        ['text' => $permintaan->posko],
                        ['text' => $permintaan->jenis_kebutuhan],
                        ['text' => Carbon::parse($permintaan->created_at)->format('d/m/Y H:i')],
                    ],
                ])->all()
            : [];

        return [
            $this->daftar(
                'stok-di-bawah-minimum', 'Stok di Bawah Batas Minimum',
                ['Posko', 'Barang', 'Stok / Minimum'], $stokTersedia,
                $stokMenipis, 'Tidak ada stok di bawah batas minimum.', 'stok-posko.index', false,
            ),
            $this->daftar(
                'permintaan-diajukan', 'Permintaan Mendesak Diajukan',
                ['Posko', 'Kebutuhan', 'Waktu Diajukan'], $permintaanTersedia,
                $permintaanDiajukan, 'Tidak ada permintaan yang berstatus Diajukan.', 'admin.permintaan-mendesak.index', false,
            ),
        ];
    }

    private function daftar(
        string $key,
        string $judul,
        array $kolom,
        bool $tersedia,
        array $items,
        string $pesanKosong,
        string $routeName,
        bool $admin,
    ): array {
        return [
            'key' => $key,
            'judul' => $judul,
            'kolom' => $kolom,
            'tersedia' => $tersedia,
            'items' => $items,
            'pesanKosong' => $pesanKosong,
            'url' => $this->urlDaftar($routeName, $admin),
        ];
    }

    private function urlDaftar(string $routeName, bool $admin): ?string
    {
        $bolehDiakses = match ($routeName) {
            'posko.index', 'laporan-kejadian.index' => $admin,
            'stok-posko.index', 'admin.permintaan-mendesak.index' => true,
            default => false,
        };

        return $bolehDiakses && Route::has($routeName) ? route($routeName) : null;
    }

    private function kartu(string $judul, int|string $angka, string $keterangan, ?string $routeName, array $rincian = [], ?array $badge = null): array
    {
        $routeYangDiizinkan = Auth::user()->isAdminBpbd()
            ? [
                'wilayah-terdampak.index', 'posko.index', 'pengungsi.index',
                'admin.permintaan-mendesak.index', 'stok-posko.index', 'laporan-kejadian.index',
            ]
            : ['pengungsi.index', 'stok-posko.index', 'admin.permintaan-mendesak.index'];
        $routeDiizinkan = $routeName !== null
            && in_array($routeName, $routeYangDiizinkan, true)
            && Route::has($routeName);

        return [
            'judul' => $judul,
            'angka' => $angka,
            'keterangan' => $keterangan,
            'rincian' => $rincian,
            'badge' => $badge,
            'url' => $routeDiizinkan ? route($routeName) : null,
        ];
    }

    private function countIfTable(string $table, ?callable $filter = null): int|string
    {
        if (! Schema::hasTable($table)) {
            return 'Belum tersedia';
        }

        $query = DB::table($table);
        if ($filter) {
            $filter($query);
        }

        return $query->count();
    }

    private function angkaTabel(string $table, int $angka): int|string
    {
        return Schema::hasTable($table) ? $angka : 'Belum tersedia';
    }
}
