<?php

namespace App\Http\Controllers;

use App\Http\Requests\DistribusiBantuanRequest;
use App\Models\DistribusiBantuan;
use App\Models\PermintaanMendesak;
use App\Models\StokPosko;
use App\Services\StokService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Database\Query\Builder;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Illuminate\View\View;
use Symfony\Component\HttpFoundation\StreamedResponse;

class DistribusiBantuanController extends Controller
{
    public function __construct(private StokService $stokService)
    {
    }

    public function index(Request $request): View
    {
        $poskoId = $request->user()->posko_id;
        abort_if($poskoId === null, 403);

        $rules = [
            'cari' => ['nullable', 'string', 'max:255'],
            'stok_posko_id' => ['nullable', 'integer', 'min:1'],
            'tanggal_mulai' => ['nullable', 'date_format:Y-m-d'],
            'tanggal_selesai' => ['nullable', 'date_format:Y-m-d'],
        ];

        if ($request->query('tanggal_mulai')) {
            $rules['tanggal_selesai'][] = 'after_or_equal:tanggal_mulai';
        }

        $filter = $request->validate($rules, [
            'cari.string' => 'Pencarian harus berupa teks.',
            'cari.max' => 'Pencarian maksimal 255 karakter.',
            'stok_posko_id.integer' => 'Barang yang dipilih tidak valid.',
            'tanggal_mulai.date_format' => 'Tanggal awal harus berformat tahun-bulan-tanggal.',
            'tanggal_selesai.date_format' => 'Tanggal akhir harus berformat tahun-bulan-tanggal.',
            'tanggal_selesai.after_or_equal' => 'Tanggal akhir harus sama atau setelah tanggal awal.',
        ]);

        $permintaanTersedia = Schema::hasTable('permintaan_mendesak');
        $permintaanMendesaks = $permintaanTersedia
            ? PermintaanMendesak::query()
                ->orderByDesc('created_at')
                ->get(['id', 'kode_pelacakan', 'jenis_kebutuhan', 'posko'])
            : collect();

        $distribusiQuery = DistribusiBantuan::query()
            ->with('stokPosko')
            ->where('posko_id', $poskoId)
            ->orderByDesc('tanggal_distribusi')
            ->orderByDesc('id');

        if (! empty($filter['cari']) && trim($filter['cari']) !== '') {
            $kataKunci = trim($filter['cari']);
            $distribusiQuery->where(function ($query) use ($kataKunci): void {
                $query->where('penerima', 'like', '%'.$kataKunci.'%')
                    ->orWhereHas('stokPosko', function ($stokQuery) use ($kataKunci): void {
                        $stokQuery->where('nama_barang', 'like', '%'.$kataKunci.'%')
                            ->orWhere('kode_barang', 'like', '%'.$kataKunci.'%');
                    });
            });
        }

        if (! empty($filter['stok_posko_id'])) {
            $distribusiQuery->where('stok_posko_id', (int) $filter['stok_posko_id']);
        }

        if (! empty($filter['tanggal_mulai'])) {
            $distribusiQuery->whereDate('tanggal_distribusi', '>=', $filter['tanggal_mulai']);
        }

        if (! empty($filter['tanggal_selesai'])) {
            $distribusiQuery->whereDate('tanggal_distribusi', '<=', $filter['tanggal_selesai']);
        }

        if ($permintaanTersedia) {
            $distribusiQuery->with('permintaanMendesak');
        }

        return view('distribusi_bantuan.index', [
            'distribusis' => $distribusiQuery->paginate(15)->withQueryString(),
            'pilihanStok' => StokPosko::query()
                ->where('posko_id', $poskoId)
                ->orderBy('nama_barang')
                ->get(['id', 'nama_barang', 'kode_barang']),
            'stokPoskos' => StokPosko::query()
                ->where('posko_id', $poskoId)
                ->where('jumlah_stok', '>', 0)
                ->orderBy('nama_barang')
                ->get(),
            'permintaanMendesaks' => $permintaanMendesaks,
            'permintaanTersedia' => $permintaanTersedia,
            'filter' => $filter,
        ]);
    }

    public function rekapAdmin(Request $request): View
    {
        $filter = $this->validasiFilterAdmin($request);
        $queryDasar = $this->queryDasarRekap($filter);

        $rekap = $this->queryRekapAdmin($filter)
            ->paginate(20)
            ->withQueryString();

        $pilihanPosko = DB::table('distribusi_bantuan as distribusi')
            ->join('stok_poskos as stok', 'stok.id', '=', 'distribusi.stok_posko_id')
            ->select('distribusi.posko_id')
            ->selectRaw('MAX(stok.nama_posko) AS nama_posko')
            ->groupBy('distribusi.posko_id')
            ->orderBy('nama_posko')
            ->get();

        return view('distribusi_bantuan.rekap-admin', [
            'rekap' => $rekap,
            'totalCatatan' => (clone $queryDasar)->count('distribusi.id'),
            'totalPosko' => (clone $queryDasar)->distinct()->count('distribusi.posko_id'),
            'pilihanPosko' => $pilihanPosko,
            'filter' => $filter,
        ]);
    }

    public function exportAdmin(Request $request): StreamedResponse
    {
        $filter = $this->validasiFilterAdmin($request);
        $barisRekap = $this->queryRekapAdmin($filter);

        return response()->streamDownload(function () use ($barisRekap): void {
            $output = fopen('php://output', 'w');
            fwrite($output, "\xEF\xBB\xBF");
            fputcsv($output, [
                'Posko',
                'Barang',
                'Total disalurkan',
                'Satuan',
                'Jumlah catatan',
                'Distribusi terakhir',
            ], ',', '"', '\\');

            foreach ($barisRekap->cursor() as $baris) {
                fputcsv($output, [
                    $this->amankanNilaiCsv($baris->nama_posko),
                    $this->amankanNilaiCsv($baris->nama_barang),
                    (int) $baris->total_disalurkan,
                    $this->amankanNilaiCsv($baris->satuan),
                    (int) $baris->jumlah_catatan,
                    $baris->tanggal_terakhir,
                ], ',', '"', '\\');
            }

            fclose($output);
        }, 'rekap-distribusi-bantuan.csv', [
            'Content-Type' => 'text/csv; charset=UTF-8',
        ]);
    }

    private function validasiFilterAdmin(Request $request): array
    {
        $rules = [
            'posko_id' => ['nullable', 'integer', 'min:1'],
            'tanggal_mulai' => ['nullable', 'date_format:Y-m-d'],
            'tanggal_selesai' => ['nullable', 'date_format:Y-m-d'],
        ];

        if ($request->query('tanggal_mulai')) {
            $rules['tanggal_selesai'][] = 'after_or_equal:tanggal_mulai';
        }

        return $request->validate($rules, [
            'posko_id.integer' => 'Posko yang dipilih tidak valid.',
            'tanggal_mulai.date_format' => 'Tanggal awal harus berformat tahun-bulan-tanggal.',
            'tanggal_selesai.date_format' => 'Tanggal akhir harus berformat tahun-bulan-tanggal.',
            'tanggal_selesai.after_or_equal' => 'Tanggal akhir harus sama atau setelah tanggal awal.',
        ]);
    }

    private function queryDasarRekap(array $filter): Builder
    {
        $query = DB::table('distribusi_bantuan as distribusi')
            ->join('stok_poskos as stok', 'stok.id', '=', 'distribusi.stok_posko_id');

        if (! empty($filter['posko_id'])) {
            $query->where('distribusi.posko_id', (int) $filter['posko_id']);
        }

        if (! empty($filter['tanggal_mulai'])) {
            $query->whereDate('distribusi.tanggal_distribusi', '>=', $filter['tanggal_mulai']);
        }

        if (! empty($filter['tanggal_selesai'])) {
            $query->whereDate('distribusi.tanggal_distribusi', '<=', $filter['tanggal_selesai']);
        }

        return $query;
    }

    private function queryRekapAdmin(array $filter): Builder
    {
        return $this->queryDasarRekap($filter)
            ->select(
                'distribusi.posko_id',
                'stok.nama_posko',
                'stok.nama_barang',
                'stok.satuan',
            )
            ->selectRaw('SUM(distribusi.jumlah) AS total_disalurkan')
            ->selectRaw('COUNT(distribusi.id) AS jumlah_catatan')
            ->selectRaw('MAX(distribusi.tanggal_distribusi) AS tanggal_terakhir')
            ->groupBy('distribusi.posko_id', 'stok.nama_posko', 'stok.nama_barang', 'stok.satuan')
            ->orderBy('stok.nama_posko')
            ->orderBy('stok.nama_barang');
    }

    private function amankanNilaiCsv(string $nilai): string
    {
        return preg_match('/^[\s]*[=+\-@]/u', $nilai) === 1
            ? "'{$nilai}"
            : $nilai;
    }

    public function store(DistribusiBantuanRequest $request): RedirectResponse
    {
        $data = $request->validated();
        $poskoId = (int) $request->user()->posko_id;
        $stok = StokPosko::query()
            ->where('posko_id', $poskoId)
            ->findOrFail((int) $data['stok_posko_id']);

        $this->stokService->distribusikan($stok, [
            'posko_id' => $poskoId,
            'tanggal_distribusi' => $data['tanggal_distribusi'],
            'penerima' => $data['penerima'],
            'permintaan_mendesak_id' => $data['permintaan_mendesak_id'] ?? null,
            'jumlah' => (int) $data['jumlah'],
        ]);

        return redirect()
            ->route('distribusi-bantuan.index')
            ->with('success', 'Distribusi bantuan berhasil dicatat dan stok diperbarui.');
    }

    public function edit(Request $request, DistribusiBantuan $distribusi): View
    {
        $poskoId = (int) $request->user()->posko_id;
        abort_unless((int) $distribusi->posko_id === $poskoId, 404);

        $permintaanTersedia = Schema::hasTable('permintaan_mendesak');
        $permintaanMendesaks = $permintaanTersedia
            ? PermintaanMendesak::query()
                ->orderByDesc('created_at')
                ->get(['id', 'kode_pelacakan', 'jenis_kebutuhan', 'posko'])
            : collect();

        return view('distribusi_bantuan.edit', [
            'distribusi' => $distribusi->load('stokPosko'),
            'stokPoskos' => StokPosko::query()
                ->where('posko_id', $poskoId)
                ->orderBy('nama_barang')
                ->get(),
            'permintaanMendesaks' => $permintaanMendesaks,
            'permintaanTersedia' => $permintaanTersedia,
        ]);
    }

    public function update(DistribusiBantuanRequest $request, DistribusiBantuan $distribusi): RedirectResponse
    {
        $poskoId = (int) $request->user()->posko_id;
        abort_unless((int) $distribusi->posko_id === $poskoId, 404);

        $this->stokService->ubahDistribusi($distribusi, $request->validated(), $poskoId);

        return redirect()
            ->route('distribusi-bantuan.index')
            ->with('success', 'Catatan distribusi berhasil diperbarui dan stok disesuaikan.');
    }

    public function destroy(Request $request, DistribusiBantuan $distribusi): RedirectResponse
    {
        $poskoId = (int) $request->user()->posko_id;
        abort_unless((int) $distribusi->posko_id === $poskoId, 404);

        $this->stokService->hapusDistribusi($distribusi, $poskoId);

        return redirect()
            ->route('distribusi-bantuan.index')
            ->with('success', 'Catatan distribusi dihapus dan stok telah dikembalikan.');
    }
}
