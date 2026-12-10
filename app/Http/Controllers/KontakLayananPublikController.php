<?php

namespace App\Http\Controllers;

use App\Models\KontakLayanan;
use Illuminate\Http\Request;
use Illuminate\View\View;

class KontakLayananPublikController extends Controller
{
    public function index(Request $request): View
    {
        $jenis = (string) $request->query('jenis', '');
        $desa = trim((string) $request->query('desa', ''));

        $kontaks = KontakLayanan::query()
            ->aktif()
            ->when(
                in_array($jenis, KontakLayanan::JENIS_LAYANAN, true),
                fn ($query) => $query->where('jenis_layanan', $jenis)
            )
            ->when($desa !== '', fn ($query) => $query->where('desa_kelurahan', $desa))
            ->orderBy('jenis_layanan')
            ->orderBy('nama_instansi')
            ->paginate(10)
            ->withQueryString();

        $desaList = KontakLayanan::query()
            ->aktif()
            ->whereNotNull('desa_kelurahan')
            ->distinct()
            ->orderBy('desa_kelurahan')
            ->pluck('desa_kelurahan');

        return view('kontak_layanan.publik', [
            'kontaks' => $kontaks,
            'jenisList' => KontakLayanan::JENIS_LAYANAN,
            'desaList' => $desaList,
            'jenisDipilih' => $jenis,
            'desaDipilih' => $desa,
        ]);
    }
}