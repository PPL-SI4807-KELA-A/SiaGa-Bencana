@extends('layouts.guest')

@section('title', 'Kontak Layanan Darurat - SiaGa Bencana')
@section('menu_aktif', 'kontak')

@section('content')
<div class="mx-auto" style="max-width: 820px;">
    <h1 class="h4 fw-bold mb-1">Kontak Layanan Darurat</h1>
    <p class="text-body-secondary mb-4">Instansi yang dapat dihubungi dalam keadaan darurat.</p>

    <form method="GET" action="{{ route('kontak-layanan-publik.index') }}" class="sg-card p-3 mb-4">
        <div class="row g-2 align-items-end">
            <div class="col-md-5">
                <label for="jenis" class="form-label mb-1">Jenis Layanan</label>
                <select id="jenis" name="jenis" class="form-select">
                    <option value="">Semua jenis</option>
                    @foreach ($jenisList as $jenis)
                        <option value="{{ $jenis }}" @selected($jenisDipilih === $jenis)>{{ $jenis }}</option>
                    @endforeach
                </select>
            </div>
            <div class="col-md-5">
                <label for="desa" class="form-label mb-1">Desa/Kelurahan</label>
                <select id="desa" name="desa" class="form-select">
                    <option value="">Semua desa/kelurahan</option>
                    @foreach ($desaList as $desa)
                        <option value="{{ $desa }}" @selected($desaDipilih === $desa)>{{ $desa }}</option>
                    @endforeach
                </select>
            </div>
            <div class="col-md-2 d-grid">
                <button type="submit" class="btn btn-sg">Saring</button>
            </div>
        </div>
    </form>

    @forelse ($kontaks as $kontak)
        <div class="sg-card p-4 mb-3">
            <div class="d-flex flex-wrap justify-content-between align-items-start gap-2 mb-1">
                <h2 class="h6 fw-bold mb-0">{{ $kontak->nama_instansi }}</h2>
                <span class="badge bg-secondary">{{ $kontak->jenis_layanan }}</span>
            </div>
            <div class="small text-body-secondary mb-2">{{ $kontak->desa_kelurahan ?? 'Semua wilayah' }}</div>
            <a href="tel:{{ preg_replace('/[^0-9+]/', '', $kontak->nomor_telepon) }}" class="fw-semibold text-decoration-none">
                <i class="bi bi-telephone me-1"></i>{{ $kontak->nomor_telepon }}
            </a>
        </div>
    @empty
        <div class="sg-card p-5 text-center text-body-secondary">
            <i class="bi bi-telephone fs-2 d-block mb-2"></i>
            Tidak ada kontak layanan yang sesuai.
        </div>
    @endforelse

    <div class="mt-3">{{ $kontaks->links('pagination::bootstrap-5') }}</div>
</div>
@endsection