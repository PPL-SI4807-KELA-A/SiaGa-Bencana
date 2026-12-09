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
}
