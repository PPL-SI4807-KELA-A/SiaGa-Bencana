<?php

namespace App\Http\Controllers;

use App\Http\Requests\KondisiMedisRequest;
use App\Models\KondisiMedis;
use App\Models\Pengungsi;
use Illuminate\Http\RedirectResponse;
use Illuminate\Support\Facades\Auth;
use Illuminate\View\View;

class KondisiMedisController extends Controller
{
    public function index(Pengungsi $pengungsi): View
    {
        $this->pastikanBolehMelihat($pengungsi);

        $catatan = KondisiMedis::query()
            ->where('pengungsi_id', $pengungsi->id)
            ->orderByDesc('tanggal_periksa')
            ->orderByDesc('id')
            ->paginate(10);

        return view('kondisi_medis.index', [
            'pengungsi' => $pengungsi,
            'catatan' => $catatan,
            'terkini' => KondisiMedis::terkini($pengungsi->id),
            'namaPosko' => Pengungsi::infoPosko((int) $pengungsi->posko_id)['nama'],
            'bisaKelola' => Pengungsi::bolehKelola(Auth::user()),
            'tingkatList' => KondisiMedis::TINGKAT,
        ]);
    }

    public function store(KondisiMedisRequest $request, Pengungsi $pengungsi): RedirectResponse
    {
        $this->pastikanBolehMengelola($pengungsi);

        KondisiMedis::create([
            ...$request->validated(),
            'pengungsi_id' => $pengungsi->id,
            'dicatat_oleh' => Auth::id(),
        ]);

        return redirect()
            ->route('kondisi-medis.index', $pengungsi)
            ->with('success', 'Catatan pemeriksaan berhasil ditambahkan.');
    }

    public function update(KondisiMedisRequest $request, KondisiMedis $kondisiMedis): RedirectResponse
    {
        $pengungsi = Pengungsi::query()->findOrFail($kondisiMedis->pengungsi_id);
        $this->pastikanBolehMengelola($pengungsi);

        $kondisiMedis->update($request->validated());

        return redirect()
            ->route('kondisi-medis.index', $pengungsi)
            ->with('success', 'Catatan pemeriksaan berhasil diperbarui.');
    }

    public function destroy(KondisiMedis $kondisiMedis): RedirectResponse
    {
        $pengungsi = Pengungsi::query()->findOrFail($kondisiMedis->pengungsi_id);
        $this->pastikanBolehMengelola($pengungsi);

        $kondisiMedis->delete();

        return redirect()
            ->route('kondisi-medis.index', $pengungsi)
            ->with('success', 'Catatan pemeriksaan berhasil dihapus.');
    }

    /** Admin BPBD boleh melihat semua; Relawan Posko hanya pengungsi di poskonya. */
    private function pastikanBolehMelihat(Pengungsi $pengungsi): void
    {
        $user = Auth::user();

        if (Pengungsi::adalahAdmin($user)) {
            return;
        }

        abort_unless(Pengungsi::bolehKelola($user), 403);
        abort_unless((int) $pengungsi->posko_id === (int) $user->posko_id, 404);
    }

    /** Hanya Relawan Posko di posko yang sama yang boleh menambah, mengubah, dan menghapus. */
    private function pastikanBolehMengelola(Pengungsi $pengungsi): void
    {
        $user = Auth::user();

        abort_unless(Pengungsi::bolehKelola($user), 403);
        abort_unless((int) $pengungsi->posko_id === (int) $user->posko_id, 404);
    }
}
