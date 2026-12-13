<?php

namespace App\Http\Controllers;

use App\Models\LaporanKejadian;
use App\Models\VerifikasiLaporan;
use Illuminate\Http\Request;

class VerifikasiLaporanController extends Controller
{
    private const TAB = ['menunggu', 'terverifikasi', 'ditolak'];

    public function index(Request $request)
    {
        $tab = in_array($request->query('tab'), self::TAB, true) ? $request->query('tab') : 'menunggu';
        $cari = trim((string) $request->query('q', ''));

        $query = LaporanKejadian::with(['kategori', 'verifikasi']);

        if ($tab === 'menunggu') {
            $query->whereDoesntHave('verifikasi');
        } else {
            $hasil = $tab === 'terverifikasi' ? VerifikasiLaporan::TERVERIFIKASI : VerifikasiLaporan::DITOLAK;
            $query->whereHas('verifikasi', fn ($v) => $v->where('hasil', $hasil));
        }

        if ($cari !== '') {
            $query->where(function ($w) use ($cari) {
                $w->where('kode_pelacakan', 'like', "%{$cari}%")
                  ->orWhere('desa_kelurahan', 'like', "%{$cari}%");
            });
        }

        return view('verifikasi_laporan.index', [
            'laporan' => $query->latest()->paginate(10)->withQueryString(),
            'tab' => $tab,
            'cari' => $cari,
            'jumlah' => [
                'menunggu' => LaporanKejadian::whereDoesntHave('verifikasi')->count(),
                'terverifikasi' => VerifikasiLaporan::where('hasil', VerifikasiLaporan::TERVERIFIKASI)->count(),
                'ditolak' => VerifikasiLaporan::where('hasil', VerifikasiLaporan::DITOLAK)->count(),
            ],
        ]);
    }

    public function show(LaporanKejadian $laporan)
    {
        $laporan->load(['kategori', 'verifikasi']);

        return view('verifikasi_laporan.show', compact('laporan'));
    }
}