<?php

namespace App\Http\Controllers;

use App\Http\Requests\PengumumanRequest;
use App\Models\Pengumuman;
use Illuminate\Http\RedirectResponse;
use Illuminate\Support\Facades\Auth;
use Illuminate\View\View;

class PengumumanController extends Controller
{
    public function index(): View
    {
        $pengumumans = Pengumuman::query()
            ->orderByDesc('tanggal_tayang')
            ->orderByDesc('id')
            ->paginate(10);

        return view('pengumuman.index', compact('pengumumans'));
    }

    public function create(): View
    {
        return view('pengumuman.create', [
            'kategoriList' => Pengumuman::KATEGORI,
            'statusList' => Pengumuman::STATUS,
        ]);
    }

    public function store(PengumumanRequest $request): RedirectResponse
    {
        Pengumuman::create([
            ...$request->validated(),
            'dicatat_oleh' => Auth::id(),
        ]);

        return redirect()
            ->route('pengumuman.index')
            ->with('success', 'Pengumuman berhasil ditambahkan.');
    }

    public function edit(Pengumuman $pengumuman): View
    {
        return view('pengumuman.edit', [
            'pengumuman' => $pengumuman,
            'kategoriList' => Pengumuman::KATEGORI,
            'statusList' => Pengumuman::STATUS,
        ]);
    }

    public function update(PengumumanRequest $request, Pengumuman $pengumuman): RedirectResponse
    {
        $pengumuman->update($request->validated());

        return redirect()
            ->route('pengumuman.index')
            ->with('success', 'Pengumuman berhasil diperbarui.');
    }

    public function destroy(Pengumuman $pengumuman): RedirectResponse
    {
        $pengumuman->delete();

        return redirect()
            ->route('pengumuman.index')
            ->with('success', 'Pengumuman berhasil dihapus.');
    }
}