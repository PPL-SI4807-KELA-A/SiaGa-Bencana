<?php

namespace App\Http\Controllers;

use App\Models\Posko;
use Illuminate\Contracts\View\View;
use Illuminate\Database\Query\Builder;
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
            $posko = Posko::query()->find($user->posko_id);
        }

        if (! $admin && ! $posko) {
            return view('dashboard', [
                'admin' => false,
                'kartu' => [],
                'poskoTidakTerhubung' => true,
                'waktuData' => now()->format('d/m/Y H:i'),
            ]);
        }

        return view('dashboard', [
            'admin' => $admin,
            'kartu' => $admin ? $this->kartuAdmin() : $this->kartuRelawan($posko),
            'poskoTidakTerhubung' => false,
            'waktuData' => now()->format('d/m/Y H:i'),
        ]);
    }

    private function kartuAdmin(): array
    {
        $poskoAktif = [];
        if (Schema::hasTable('posko')) {
            $poskoAktif = Posko::query()->where('is_aktif', true)->get();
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
            $this->kartu('Posko saya', $posko->nama_posko, $posko->jumlah_terisi.' dari '.$posko->kapasitas.' orang terisi', null, [], [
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
