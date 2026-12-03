<?php

namespace App\Http\Controllers;

use App\Models\Pengumuman;
use Illuminate\View\View;

class PengumumanPublikController extends Controller
{
    public function index(): View
    {
        $pengumumans = Pengumuman::query()
            ->tayang()
            ->orderByDesc('tanggal_tayang')
            ->orderByDesc('id')
            ->paginate(10);

        return view('pengumuman.publik', compact('pengumumans'));
    }
}