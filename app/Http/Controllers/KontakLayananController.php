<?php

namespace App\Http\Controllers;

use App\Http\Requests\KontakLayananRequest;
use App\Models\KontakLayanan;
use Illuminate\Http\RedirectResponse;
use Illuminate\Support\Facades\Auth;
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

    public function create(): View
    {
        return view('kontak_layanan.create', [
            'jenisList' => KontakLayanan::JENIS_LAYANAN,
        ]);
    }

    public function store(KontakLayananRequest $request): RedirectResponse
    {
        KontakLayanan::create([
            ...$request->validated(),
            'aktif' => true,
            'dicatat_oleh' => Auth::id(),
        ]);

        return redirect()
            ->route('kontak-layanan.index')
            ->with('success', 'Kontak layanan berhasil ditambahkan.');
    }

    public function edit(KontakLayanan $kontakLayanan): View
    {
        return view('kontak_layanan.edit', [
            'kontak' => $kontakLayanan,
            'jenisList' => KontakLayanan::JENIS_LAYANAN,
        ]);
    }

    public function update(KontakLayananRequest $request, KontakLayanan $kontakLayanan): RedirectResponse
    {
        $kontakLayanan->update($request->validated());

        return redirect()
            ->route('kontak-layanan.index')
            ->with('success', 'Kontak layanan berhasil diperbarui.');
    }

    public function destroy(KontakLayanan $kontakLayanan): RedirectResponse
    {
        $kontakLayanan->delete();

        return redirect()
            ->route('kontak-layanan.index')
            ->with('success', 'Kontak layanan berhasil dihapus.');
    }
}