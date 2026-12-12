<?php

namespace App\Http\Controllers;

use App\Http\Requests\PenerimaanLogistikRequest;
use App\Http\Requests\UbahJumlahPenerimaanRequest;
use App\Models\PenerimaanLogistik;
use App\Models\StokPosko;
use App\Models\SumberBantuan;
use App\Services\StokService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class PenerimaanLogistikController extends Controller
{
    public function __construct(private StokService $stokService)
    {
    }

    public function index(Request $request): View
    {
        abort_unless($request->user()?->role === 'Relawan Posko', 403);

        $poskoId = $request->user()->posko_id;
        abort_if($poskoId === null, 403);

        return view('penerimaan_logistik.index', [
            'penerimaans' => PenerimaanLogistik::query()
                ->with(['stokPosko', 'sumberBantuan'])
                ->where('posko_id', $poskoId)
                ->latest()
                ->paginate(15),
            'stokPoskos' => StokPosko::query()
                ->where('posko_id', $poskoId)
                ->orderBy('nama_barang')
                ->get(),
            'sumberBantuans' => SumberBantuan::query()
                ->where('aktif', true)
                ->orderBy('jenis')
                ->orderBy('nama')
                ->get(),
        ]);
    }

    public function store(PenerimaanLogistikRequest $request): RedirectResponse
    {
        $data = $request->validated();
        $poskoId = (int) $request->user()->posko_id;
        $stok = StokPosko::query()
            ->where('posko_id', $poskoId)
            ->findOrFail((int) $data['stok_posko_id']);

        $this->stokService->terimaLogistik($stok, [
            'posko_id' => $poskoId,
            'sumber_bantuan_id' => (int) $data['sumber_bantuan_id'],
            'jumlah' => (int) $data['jumlah'],
        ]);

        return redirect()
            ->route('penerimaan-logistik.index')
            ->with('success', 'Penerimaan logistik berhasil dicatat dan stok diperbarui.');
    }

    public function edit(Request $request, PenerimaanLogistik $penerimaanLogistik): View
    {
        abort_unless($request->user()?->role === 'Relawan Posko', 403);

        $poskoId = $request->user()->posko_id;
        abort_if($poskoId === null, 403);

        $penerimaan = PenerimaanLogistik::query()
            ->with(['stokPosko', 'sumberBantuan'])
            ->where('posko_id', $poskoId)
            ->findOrFail($penerimaanLogistik->getKey());

        return view('penerimaan_logistik.edit', compact('penerimaan'));
    }

    public function update(UbahJumlahPenerimaanRequest $request, PenerimaanLogistik $penerimaanLogistik): RedirectResponse
    {
        $poskoId = (int) $request->user()->posko_id;

        $this->stokService->ubahJumlahPenerimaan(
            $penerimaanLogistik,
            (int) $request->validated('jumlah'),
            $poskoId,
        );

        return redirect()
            ->route('penerimaan-logistik.index')
            ->with('success', 'Jumlah penerimaan berhasil diperbarui dan stok disesuaikan.');
    }
}
