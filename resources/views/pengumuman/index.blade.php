@extends('layouts.app')

@section('title', 'Pengumuman Darurat')
@section('judul', 'Pengumuman Darurat')
@section('subjudul', 'Kelola pengumuman tanggap darurat agar warga memperoleh informasi resmi yang terkini')
@section('menu_aktif', 'pengumuman')

@section('content')
<div class="container-fluid px-0" style="max-width: 1200px;">
    @if (session('success'))
        <div class="alert alert-success alert-dismissible fade show" role="status">
            {{ session('success') }}
            <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Tutup"></button>
        </div>
    @endif

    <div class="d-flex justify-content-end mb-3">
        <a href="{{ route('pengumuman.create') }}" class="btn btn-sg">
            <i class="bi bi-plus-lg me-1"></i>Tambah Pengumuman
        </a>
    </div>

    <div class="sg-card overflow-hidden">
        @if ($pengumumans->isEmpty())
            <div class="text-center text-body-secondary py-5">
                <i class="bi bi-megaphone fs-2 d-block mb-2"></i>
                Belum ada pengumuman.
            </div>
        @else
            <div class="table-responsive">
                <table class="table table-hover align-middle mb-0">
                    <thead class="table-light">
                        <tr>
                            <th>No</th>
                            <th>Judul</th>
                            <th>Kategori</th>
                            <th>Tanggal Tayang</th>
                            <th>Status</th>
                            <th class="text-end">Aksi</th>
                        </tr>
                    </thead>
                    <tbody>
                        @foreach ($pengumumans as $pengumuman)
                            <tr>
                                <td>{{ $pengumumans->firstItem() + $loop->index }}</td>
                                <td class="fw-semibold">{{ $pengumuman->judul }}</td>
                                <td>
                                    <span class="badge {{ \App\Models\Pengumuman::WARNA_KATEGORI[$pengumuman->kategori] ?? 'bg-secondary' }}">
                                        {{ $pengumuman->kategori }}
                                    </span>
                                </td>
                                <td>{{ $pengumuman->tanggal_tayang->format('d/m/Y') }}</td>
                                <td>
                                    <span class="badge {{ \App\Models\Pengumuman::WARNA_STATUS[$pengumuman->status] ?? 'bg-secondary' }}">
                                        {{ $pengumuman->status }}
                                    </span>
                                </td>
                                <td class="text-end text-nowrap">
                                    <a href="{{ route('pengumuman.edit', $pengumuman) }}"
                                       class="btn btn-sm btn-outline-primary"
                                       aria-label="Ubah {{ $pengumuman->judul }}">
                                        <i class="bi bi-pencil"></i>
                                    </a>
                                    <form method="POST"
                                          action="{{ route('pengumuman.destroy', $pengumuman) }}"
                                          class="d-inline"
                                          onsubmit="return confirm('Hapus pengumuman ini?');">
                                        @csrf
                                        @method('DELETE')
                                        <button type="submit" class="btn btn-sm btn-outline-danger"
                                                aria-label="Hapus {{ $pengumuman->judul }}">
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

    <div class="mt-3">{{ $pengumumans->links('pagination::bootstrap-5') }}</div>
</div>
@endsection