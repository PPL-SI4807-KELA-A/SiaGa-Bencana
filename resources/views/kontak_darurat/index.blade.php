@extends('layouts.app')

@section('title', 'Kontak Darurat')
@section('judul', 'Kontak Darurat')
@section('subjudul', $pengungsi->nama)
@section('menu_aktif', 'pengungsi')

@push('styles')
<style>
    .kontak-page .stat-label { font-size: .6875rem; color: var(--sg-muted); }
    .kontak-page .table thead th { font-size: .68rem; letter-spacing: .06em; text-transform: uppercase; color: var(--sg-muted); font-weight: 600; background: #FAF6EE; }
    .kontak-page .nav-tabs { border-bottom: 1px solid var(--sg-card-border); }
    .kontak-page .nav-tabs .nav-link { color: var(--sg-muted); border: 0; border-bottom: 2px solid transparent; border-radius: 0; padding: .7rem 1rem; }
    .kontak-page .nav-tabs .nav-link.active { color: var(--sg-accent); border-bottom-color: var(--sg-accent); background: transparent; font-weight: 600; }
</style>
@endpush

@section('content')
<div class="container-fluid px-0 kontak-page" style="max-width: 1200px;">
    @if (session('success'))
        <div class="alert alert-success alert-dismissible fade show" role="status">
            {{ session('success') }}
            <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Tutup"></button>
        </div>
    @endif

    <div class="sg-card p-3 mb-3">
        <a href="{{ route('pengungsi.index') }}" class="text-decoration-none small"><i class="bi bi-arrow-left me-1"></i>Kembali ke Data Pengungsi</a>
        <h2 class="fs-5 fw-bold mt-2 mb-1">{{ $pengungsi->nama }}</h2>
        <div class="stat-label">{{ $pengungsi->jenis_kelamin }} &middot; {{ $pengungsi->kelompok_usia }} &middot; {{ $namaPosko }}</div>
        <div class="stat-label">{{ $pengungsi->alamat_asal }}</div>
    </div>

    <ul class="nav nav-tabs mb-3">
        <li class="nav-item">
            <a class="nav-link" href="{{ route('kondisi-medis.index', $pengungsi) }}">Kondisi Medis</a>
        </li>
        <li class="nav-item">
            <a class="nav-link active" aria-current="page" href="{{ route('kontak-darurat.index', $pengungsi) }}">Kontak Darurat</a>
        </li>
    </ul>

    <div class="sg-card overflow-hidden">
        <div class="p-3 d-flex flex-wrap align-items-center justify-content-between gap-3">
            <h2 class="fs-6 fw-bold mb-0">Kontak Keluarga yang Dapat Dihubungi</h2>
        </div>

        @if ($kontak->isEmpty())
            <div class="text-center text-body-secondary py-5 border-top">
                <i class="bi bi-telephone fs-2 d-block mb-2"></i>
                Belum ada kontak darurat.
            </div>
        @else
            <div class="table-responsive border-top">
                <table class="table table-hover align-middle mb-0">
                    <thead>
                        <tr>
                            <th>Nama Kontak</th>
                            <th>Hubungan</th>
                            <th>Nomor Telepon</th>
                        </tr>
                    </thead>
                    <tbody>
                        @foreach ($kontak as $item)
                            <tr>
                                <td class="fw-semibold">{{ $item->nama_kontak }}</td>
                                <td>{{ $item->hubungan }}</td>
                                <td><a href="tel:{{ $item->no_telepon }}" class="text-decoration-none">{{ $item->no_telepon }}</a></td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
            <div class="p-3 border-top d-flex flex-wrap align-items-center justify-content-between gap-2">
                <div class="stat-label">Menampilkan {{ $kontak->firstItem() }}–{{ $kontak->lastItem() }} dari {{ $kontak->total() }} kontak</div>
                <div>{{ $kontak->links('pagination::bootstrap-5') }}</div>
            </div>
        @endif
    </div>
</div>
@endsection
