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
        $data = $request->validated();
        $data['alasan'] = $data['status'] === 'Ditolak' ? ($data['alasan'] ?? null) : null;

        DB::transaction(function () use ($data): void {
            $tindakLanjut = TindakLanjutPermintaan::create($data);
            $this->perbaruiStatusPermintaan($tindakLanjut->permintaan_id);
        });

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
        $data = $request->validated();
        unset($data['permintaan_id']);
        $data['alasan'] = $data['status'] === 'Ditolak' ? ($data['alasan'] ?? null) : null;

        DB::transaction(function () use ($tindakLanjut, $data): void {
            abort_unless($this->adalahTindakLanjutTerakhir($tindakLanjut), 403, 'Hanya tindak lanjut terakhir yang dapat diubah.');

            $tindakLanjut->update($data);
            $this->perbaruiStatusPermintaan($tindakLanjut->permintaan_id);
        });

        return redirect()
            ->route('tindak-lanjut-permintaan.index')
            ->with('success', 'Tindak lanjut permintaan berhasil diperbarui.');
    }

    public function destroy(TindakLanjutPermintaan $tindakLanjut): RedirectResponse
    {
        DB::transaction(function () use ($tindakLanjut): void {
            abort_unless($this->adalahTindakLanjutTerakhir($tindakLanjut), 403, 'Hanya tindak lanjut terakhir yang dapat dihapus.');

            $permintaanId = $tindakLanjut->permintaan_id;
            $tindakLanjut->delete();
            $this->perbaruiStatusPermintaan($permintaanId);
        });

        return redirect()
            ->route('tindak-lanjut-permintaan.index')
            ->with('success', 'Tindak lanjut permintaan berhasil dihapus.');
    }

    public function index(): View
    {
        $tindakLanjutTerakhir = DB::table('tindak_lanjut_permintaan as tl')
            ->whereColumn('tl.permintaan_id', 'permintaan_mendesak.id')
            ->orderByDesc('tl.id')
            ->limit(1);

        $antrean = DB::table('permintaan_mendesak')
            ->select('permintaan_mendesak.*')
            ->selectSub((clone $tindakLanjutTerakhir)->select('tl.id'), 'tindak_lanjut_terakhir_id')
            ->selectSub((clone $tindakLanjutTerakhir)->select('tl.prioritas'), 'prioritas_terakhir')
            ->selectSub((clone $tindakLanjutTerakhir)->select('tl.status'), 'status_tindak_lanjut_terakhir')
            ->orderByRaw("CASE (SELECT tl2.prioritas FROM tindak_lanjut_permintaan AS tl2 WHERE tl2.permintaan_id = permintaan_mendesak.id ORDER BY tl2.id DESC LIMIT 1) WHEN 'Tinggi' THEN 1 WHEN 'Sedang' THEN 2 WHEN 'Rendah' THEN 3 ELSE 4 END")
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
            ->orderByDesc('id')
            ->value('id');

        return (int) $idTerakhir === (int) $tindakLanjut->id;
    }

    private function perbaruiStatusPermintaan(int $permintaanId): void
    {
        $statusTerakhir = DB::table('tindak_lanjut_permintaan')
            ->where('permintaan_id', $permintaanId)
            ->orderByDesc('id')
            ->value('status') ?? 'Diajukan';

        DB::table('permintaan_mendesak')
            ->where('id', $permintaanId)
            ->update(['status' => $statusTerakhir]);
    }
}
