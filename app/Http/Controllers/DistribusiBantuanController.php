<?php

namespace App\Http\Controllers;

use App\Http\Requests\DistribusiBantuanRequest;
use App\Models\DistribusiBantuan;
use App\Models\PermintaanMendesak;
use App\Models\StokPosko;
use App\Services\StokService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Illuminate\View\View;

class DistribusiBantuanController extends Controller
{
    public function __construct(private StokService $stokService)
    {
    }

    public function index(Request $request): View
    {
        $poskoId = $request->user()->posko_id;
        abort_if($poskoId === null, 403);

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

        if ($permintaanTersedia) {
            $distribusiQuery->with('permintaanMendesak');
        }

        return view('distribusi_bantuan.index', [
            'distribusis' => $distribusiQuery->paginate(15),
            'stokPoskos' => StokPosko::query()
                ->where('posko_id', $poskoId)
                ->where('jumlah_stok', '>', 0)
                ->orderBy('nama_barang')
                ->get(),
            'permintaanMendesaks' => $permintaanMendesaks,
            'permintaanTersedia' => $permintaanTersedia,
        ]);
    }

    public function rekapAdmin(): View
    {
        $rekap = DB::table('distribusi_bantuan as distribusi')
            ->join('stok_poskos as stok', 'stok.id', '=', 'distribusi.stok_posko_id')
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
            ->orderBy('stok.nama_barang')
            ->paginate(20);

        return view('distribusi_bantuan.rekap-admin', [
            'rekap' => $rekap,
            'totalCatatan' => DB::table('distribusi_bantuan')->count(),
            'totalPosko' => DB::table('distribusi_bantuan')->distinct('posko_id')->count('posko_id'),
        ]);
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
