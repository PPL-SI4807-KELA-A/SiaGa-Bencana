<?php

namespace App\Http\Controllers;

use App\Http\Requests\VerifikasiLaporanRequest;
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

    public function store(VerifikasiLaporanRequest $request, LaporanKejadian $laporan)
    {
        if ($laporan->verifikasi()->exists()) {
            return redirect()->route('verifikasi-laporan.show', $laporan)
                ->with('error', 'Laporan ini sudah diverifikasi. Ubah atau batalkan hasil yang ada.');
        }

        $data = $request->validated();

        VerifikasiLaporan::create($data + [
            'laporan_kejadian_id' => $laporan->id,
            'user_id' => $request->user()?->id,
        ]);

        return redirect()
            ->route('verifikasi-laporan.index', ['tab' => $data['hasil'] === 'Ditolak' ? 'ditolak' : 'terverifikasi'])
            ->with('success', 'Hasil verifikasi berhasil disimpan.');
    }

    public function update(VerifikasiLaporanRequest $request, LaporanKejadian $laporan)
    {
        $verifikasi = $laporan->verifikasi ?? abort(404);

        $verifikasi->update($request->validated() + ['user_id' => $request->user()?->id]);

        return redirect()->route('verifikasi-laporan.show', $laporan)
            ->with('success', 'Hasil verifikasi berhasil diperbarui.');
    }

    public function destroy(LaporanKejadian $laporan)
    {
        $laporan->verifikasi?->delete();

        return redirect()->route('verifikasi-laporan.index', ['tab' => 'menunggu'])
            ->with('success', 'Verifikasi dibatalkan. Laporan kembali ke Menunggu Verifikasi.');
    }
}