<?php

namespace App\Http\Controllers;

use App\Http\Requests\KontakDaruratRequest;
use App\Models\KontakDarurat;
use App\Models\Pengungsi;
use Illuminate\Http\RedirectResponse;
use Illuminate\Support\Facades\Auth;
use Illuminate\View\View;

class KontakDaruratController extends Controller
{
    public function index(Pengungsi $pengungsi): View
    {
        $this->pastikanBolehMelihat($pengungsi);

        $kontak = KontakDarurat::query()
            ->where('pengungsi_id', $pengungsi->id)
            ->orderBy('nama_kontak')
            ->orderBy('id')
            ->paginate(10);

        return view('kontak_darurat.index', [
            'pengungsi' => $pengungsi,
            'kontak' => $kontak,
            'namaPosko' => Pengungsi::infoPosko((int) $pengungsi->posko_id)['nama'],
            'bisaKelola' => Pengungsi::bolehKelola(Auth::user()),
            'sarankanHubungan' => KontakDarurat::SARAN_HUBUNGAN,
        ]);
    }

    public function store(KontakDaruratRequest $request, Pengungsi $pengungsi): RedirectResponse
    {
        $this->pastikanBolehMengelola($pengungsi);

        KontakDarurat::create([
            ...$request->validated(),
            'pengungsi_id' => $pengungsi->id,
        ]);

        return redirect()
            ->route('kontak-darurat.index', $pengungsi)
            ->with('success', 'Kontak darurat berhasil ditambahkan.');
    }

    public function update(KontakDaruratRequest $request, KontakDarurat $kontakDarurat): RedirectResponse
    {
        $pengungsi = Pengungsi::query()->findOrFail($kontakDarurat->pengungsi_id);
        $this->pastikanBolehMengelola($pengungsi);

        $kontakDarurat->update($request->validated());

        return redirect()
            ->route('kontak-darurat.index', $pengungsi)
            ->with('success', 'Kontak darurat berhasil diperbarui.');
    }

    public function destroy(KontakDarurat $kontakDarurat): RedirectResponse
    {
        $pengungsi = Pengungsi::query()->findOrFail($kontakDarurat->pengungsi_id);
        $this->pastikanBolehMengelola($pengungsi);

        $kontakDarurat->delete();

        return redirect()
            ->route('kontak-darurat.index', $pengungsi)
            ->with('success', 'Kontak darurat berhasil dihapus.');
    }

    /** Admin boleh melihat semua; relawan hanya pengungsi di poskonya. */
    private function pastikanBolehMelihat(Pengungsi $pengungsi): void
    {
        $user = Auth::user();

        if (Pengungsi::adalahAdmin($user)) {
            return;
        }

        abort_unless(Pengungsi::bolehKelola($user), 403);
        abort_unless((int) $pengungsi->posko_id === (int) $user->posko_id, 404);
    }

    /** Hanya relawan di posko yang sama yang boleh mengelola kontak. */
    private function pastikanBolehMengelola(Pengungsi $pengungsi): void
    {
        $user = Auth::user();

        abort_unless(Pengungsi::bolehKelola($user), 403);
        abort_unless((int) $pengungsi->posko_id === (int) $user->posko_id, 404);
    }
}
