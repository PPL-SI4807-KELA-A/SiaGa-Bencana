<?php

namespace App\Http\Controllers;

use Illuminate\Support\Facades\DB;
use Illuminate\View\View;

class TindakLanjutPermintaanController extends Controller
{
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
