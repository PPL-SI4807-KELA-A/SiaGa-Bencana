<?php

namespace App\Http\Controllers;

use App\Http\Requests\TindakLanjutPermintaanRequest;
use App\Models\TindakLanjutPermintaan;
use Illuminate\Support\Facades\DB;
use Illuminate\Http\RedirectResponse;
use Illuminate\View\View;

class TindakLanjutPermintaanController extends Controller
{
    public function create(): View
    {
        $daftarPermintaan = DB::table('permintaan_mendesak')
            ->orderBy('created_at')
            ->orderBy('id')
            ->get(['id', 'kode_pelacakan', 'jenis_kebutuhan', 'lokasi', 'posko']);

        return view('tindak_lanjut_permintaan.create', [
            'daftarPermintaan' => $daftarPermintaan,
            'tindakLanjut' => null,
        ]);
    }

    public function store(TindakLanjutPermintaanRequest $request): RedirectResponse
    {
        TindakLanjutPermintaan::create($request->validated());

        return redirect()
            ->route('tindak-lanjut-permintaan.index')
            ->with('success', 'Tindak lanjut permintaan berhasil ditambahkan.');
    }

    public function edit(TindakLanjutPermintaan $tindakLanjut): View
    {
        abort_unless($this->adalahTindakLanjutTerakhir($tindakLanjut), 403, 'Hanya tindak lanjut terakhir yang dapat diubah.');

        $permintaan = DB::table('permintaan_mendesak')
            ->where('id', $tindakLanjut->permintaan_id)
            ->first(['id', 'kode_pelacakan', 'jenis_kebutuhan', 'lokasi']);

        abort_unless($permintaan !== null, 404);

        return view('tindak_lanjut_permintaan.edit', [
            'tindakLanjut' => $tindakLanjut,
            'permintaanTerkait' => $permintaan,
        ]);
    }

    public function update(TindakLanjutPermintaanRequest $request, TindakLanjutPermintaan $tindakLanjut): RedirectResponse
    {
        abort_unless($this->adalahTindakLanjutTerakhir($tindakLanjut), 403, 'Hanya tindak lanjut terakhir yang dapat diubah.');

        $data = $request->validated();
        unset($data['permintaan_id']);
        $tindakLanjut->update($data);

        return redirect()
            ->route('tindak-lanjut-permintaan.index')
            ->with('success', 'Tindak lanjut permintaan berhasil diperbarui.');
    }

    public function destroy(TindakLanjutPermintaan $tindakLanjut): RedirectResponse
    {
        abort_unless($this->adalahTindakLanjutTerakhir($tindakLanjut), 403, 'Hanya tindak lanjut terakhir yang dapat dihapus.');

        $tindakLanjut->delete();

        return redirect()
            ->route('tindak-lanjut-permintaan.index')
            ->with('success', 'Tindak lanjut permintaan berhasil dihapus.');
    }

    public function index(): View
    {
        $tindakLanjutTerakhir = DB::table('tindak_lanjut_permintaan as tl')
            ->whereColumn('tl.permintaan_id', 'permintaan_mendesak.id')
            ->orderByDesc('tl.created_at')
            ->orderByDesc('tl.id')
            ->limit(1);

        $antrean = DB::table('permintaan_mendesak')
            ->select('permintaan_mendesak.*')
            ->selectSub((clone $tindakLanjutTerakhir)->select('tl.id'), 'tindak_lanjut_terakhir_id')
            ->selectSub((clone $tindakLanjutTerakhir)->select('tl.prioritas'), 'prioritas_terakhir')
            ->selectSub((clone $tindakLanjutTerakhir)->select('tl.status'), 'status_tindak_lanjut_terakhir')
            ->orderByRaw("CASE prioritas_terakhir WHEN 'Tinggi' THEN 1 WHEN 'Sedang' THEN 2 WHEN 'Rendah' THEN 3 ELSE 4 END")
            ->orderBy('permintaan_mendesak.created_at')
            ->orderBy('permintaan_mendesak.id')
            ->paginate(15);

        return view('tindak_lanjut_permintaan.index', [
            'antrean' => $antrean,
        ]);
    }

    private function adalahTindakLanjutTerakhir(TindakLanjutPermintaan $tindakLanjut): bool
    {
        $idTerakhir = DB::table('tindak_lanjut_permintaan')
            ->where('permintaan_id', $tindakLanjut->permintaan_id)
            ->orderByDesc('created_at')
            ->orderByDesc('id')
            ->value('id');

        return (int) $idTerakhir === (int) $tindakLanjut->id;
    }
}
