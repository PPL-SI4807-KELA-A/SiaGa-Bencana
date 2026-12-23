@extends('layouts.app')

@section('title', 'Antrean Tindak Lanjut Permintaan')
@section('judul', 'Antrean Tindak Lanjut Permintaan')
@section('subjudul', 'Permintaan dengan prioritas tertinggi ditampilkan lebih dahulu.')
@section('menu_aktif', 'tindaklanjut')

@section('content')
<div class="container-fluid px-0">
    @if (session('success'))
        <div class="alert alert-success alert-dismissible fade show" role="status">
            {{ session('success') }}
            <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Tutup"></button>
        </div>
    @endif

    <div class="sg-card overflow-hidden">
        <div class="p-3 border-bottom d-flex flex-wrap align-items-center justify-content-between gap-2">
            <h2 class="fs-6 fw-bold mb-0">Daftar Permintaan</h2>
            <a href="{{ route('tindak-lanjut-permintaan.create') }}" class="btn btn-sg">
                <i class="bi bi-plus-lg me-1"></i>Tambah Tindak Lanjut
            </a>
        </div>

        @if ($antrean->isEmpty())
            <div class="text-center text-body-secondary py-5">
                <i class="bi bi-inbox fs-2 d-block mb-2"></i>
                Belum ada permintaan.
            </div>
        @else
            <div class="table-responsive">
                <table class="table table-hover align-middle mb-0">
                    <thead>
                        <tr>
                            <th>Kode Pelacakan</th>
                            <th>Jenis Kebutuhan</th>
                            <th>Lokasi</th>
                            <th>Posko</th>
                            <th>Prioritas</th>
                            <th>Status</th>
                            <th>Waktu Pengajuan</th>
                            <th class="text-end">Aksi</th>
                        </tr>
                    </thead>
                    <tbody>
                        @foreach ($antrean as $permintaan)
                            <tr>
                                <td class="fw-semibold">{{ $permintaan->kode_pelacakan }}</td>
                                <td>{{ $permintaan->jenis_kebutuhan }} ({{ $permintaan->perkiraan_jumlah }})</td>
                                <td>{{ $permintaan->lokasi }}</td>
                                <td>{{ $permintaan->posko ?: '—' }}</td>
                                <td>{{ $permintaan->prioritas_terakhir ?: 'Belum ditentukan' }}</td>
                                <td>{{ $permintaan->status_tindak_lanjut_terakhir ?: $permintaan->status }}</td>
                                <td>{{ \Illuminate\Support\Carbon::parse($permintaan->created_at)->format('d/m/Y H:i') }}</td>
                                <td class="text-end">
                                    @if ($permintaan->tindak_lanjut_terakhir_id)
                                        <a href="{{ route('tindak-lanjut-permintaan.edit', $permintaan->tindak_lanjut_terakhir_id) }}" class="btn btn-sm btn-outline-primary">Ubah</a>
                                        <form method="POST" action="{{ route('tindak-lanjut-permintaan.destroy', $permintaan->tindak_lanjut_terakhir_id) }}" class="d-inline" onsubmit="return confirm('Hapus tindak lanjut terakhir untuk permintaan ini?');">
                                            @csrf
                                            @method('DELETE')
                                            <button type="submit" class="btn btn-sm btn-outline-danger">Hapus</button>
                                        </form>
                                    @else
                                        <span class="text-body-secondary">—</span>
                                    @endif
                                </td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
            <div class="p-3">{{ $antrean->links('pagination::bootstrap-5') }}</div>
        @endif
    </div>
</div>
@endsection
