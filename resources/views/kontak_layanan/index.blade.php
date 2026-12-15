@extends('layouts.app')

@section('title', 'Kontak Layanan Darurat')
@section('judul', 'Kontak Layanan Darurat')
@section('subjudul', 'Kelola daftar kontak layanan darurat agar warga tahu instansi yang harus dihubungi')
@section('menu_aktif', 'kontak')

@section('content')
<div class="container-fluid px-0" style="max-width: 1200px;">
    @if (session('success'))
        <div class="alert alert-success alert-dismissible fade show" role="status">
            {{ session('success') }}
            <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Tutup"></button>
        </div>
    @endif

    <div class="d-flex justify-content-end mb-3">
        <a href="{{ route('kontak-layanan.create') }}" class="btn btn-sg">
            <i class="bi bi-plus-lg me-1"></i>Tambah Kontak
        </a>
    </div>

    <div class="sg-card overflow-hidden">
        @if ($kontaks->isEmpty())
            <div class="text-center text-body-secondary py-5">
                <i class="bi bi-telephone fs-2 d-block mb-2"></i>
                Belum ada kontak layanan.
            </div>
        @else
            <div class="table-responsive">
                <table class="table table-hover align-middle mb-0">
                    <thead class="table-light">
                        <tr>
                            <th>No</th>
                            <th>Nama Instansi</th>
                            <th>Jenis Layanan</th>
                            <th>Nomor Telepon</th>
                            <th>Desa/Kelurahan</th>
                            <th>Status</th>
                            <th class="text-end">Aksi</th>
                        </tr>
                    </thead>
                    <tbody>
                        @foreach ($kontaks as $kontak)
                            <tr>
                                <td>{{ $kontaks->firstItem() + $loop->index }}</td>
                                <td class="fw-semibold">{{ $kontak->nama_instansi }}</td>
                                <td>{{ $kontak->jenis_layanan }}</td>
                                <td>{{ $kontak->nomor_telepon }}</td>
                                <td>{{ $kontak->desa_kelurahan ?? '-' }}</td>
                                <td>
                                    <span class="badge {{ $kontak->aktif ? 'bg-success' : 'bg-secondary' }}">
                                        {{ $kontak->aktif ? 'Aktif' : 'Nonaktif' }}
                                    </span>
                                </td>
                                <td class="text-end text-nowrap">
                                    <a href="{{ route('kontak-layanan.edit', $kontak) }}"
                                       class="btn btn-sm btn-outline-primary"
                                       aria-label="Ubah {{ $kontak->nama_instansi }}">
                                        <i class="bi bi-pencil"></i>
                                    </a>
                                    <form method="POST"
                                          action="{{ route('kontak-layanan.destroy', $kontak) }}"
                                          class="d-inline"
                                          onsubmit="return confirm('Hapus kontak layanan ini?');">
                                        @csrf
                                        @method('DELETE')
                                        <button type="submit" class="btn btn-sm btn-outline-danger"
                                                aria-label="Hapus {{ $kontak->nama_instansi }}">
                                            <i class="bi bi-trash"></i>
                                        </button>
                                    </form>
                                </td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
        @endif
    </div>

    <div class="mt-3">{{ $kontaks->links('pagination::bootstrap-5') }}</div>
</div>
@endsection