<?php

namespace App\Http\Controllers;

use App\Models\KontakLayanan;
use Illuminate\View\View;

class KontakLayananController extends Controller
{
    public function index(): View
    {
        $kontaks = KontakLayanan::query()
            ->orderBy('jenis_layanan')
            ->orderBy('nama_instansi')
            ->paginate(10);

        return view('kontak_layanan.index', compact('kontaks'));
    }
}