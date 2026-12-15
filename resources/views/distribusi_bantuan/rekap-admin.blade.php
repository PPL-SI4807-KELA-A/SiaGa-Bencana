@extends('layouts.app')
@section('title', 'Rekap Distribusi Bantuan')
@section('judul', 'Rekap Distribusi Bantuan')
@section('subjudul', 'Ringkasan barang yang disalurkan oleh seluruh posko')
@section('menu_aktif', 'distribusi')

@section('content')
<div class="container-fluid py-4">
    @if ($errors->any())
        <div class="alert alert-danger" role="alert">
            <ul class="mb-0">
                @foreach ($errors->all() as $error)
                    <li>{{ $error }}</li>
                @endforeach
            </ul>
        </div>
    @endif

    <form method="GET" action="{{ route('admin.distribusi-bantuan.index') }}" class="card border-0 shadow-sm mb-4">
        <div class="card-body row g-3 align-items-end">
            <div class="col-md-4">
                <label class="form-label" for="posko_id">Posko</label>
                <select class="form-select" id="posko_id" name="posko_id">
                    <option value="">Semua posko</option>
                    @foreach ($pilihanPosko as $posko)
                        <option value="{{ $posko->posko_id }}" @selected((string) ($filter['posko_id'] ?? '') === (string) $posko->posko_id)>
                            {{ $posko->nama_posko }}
                        </option>
                    @endforeach
                </select>
            </div>
            <div class="col-md-3">
                <label class="form-label" for="tanggal_mulai">Dari tanggal</label>
                <input class="form-control" type="date" id="tanggal_mulai" name="tanggal_mulai"
                       value="{{ $filter['tanggal_mulai'] ?? '' }}">
            </div>
            <div class="col-md-3">
                <label class="form-label" for="tanggal_selesai">Sampai tanggal</label>
                <input class="form-control" type="date" id="tanggal_selesai" name="tanggal_selesai"
                       value="{{ $filter['tanggal_selesai'] ?? '' }}">
            </div>
            <div class="col-md-2 d-flex gap-2">
                <button type="submit" class="btn btn-sg">Terapkan</button>
                <a href="{{ route('admin.distribusi-bantuan.index') }}" class="btn btn-outline-secondary">Reset</a>
            </div>
            <div class="col-12">
                <a class="btn btn-outline-success"
                   href="{{ route('admin.distribusi-bantuan.export', array_filter($filter, fn ($nilai) => $nilai !== null && $nilai !== '')) }}">
                    <i class="bi bi-download me-1" aria-hidden="true"></i>Unduh CSV sesuai filter
                </a>
            </div>
        </div>
    </form>

    <div class="row g-3 mb-4">
        <div class="col-sm-6 col-xl-3">
            <section class="card border-0 shadow-sm h-100" aria-label="Jumlah catatan distribusi">
                <div class="card-body">
                    <div class="text-muted">Jumlah catatan distribusi</div>
                    <div class="fs-3 fw-semibold">{{ number_format($totalCatatan) }}</div>
                </div>
            </section>
        </div>
        <div class="col-sm-6 col-xl-3">
            <section class="card border-0 shadow-sm h-100" aria-label="Posko yang menyalurkan bantuan">
                <div class="card-body">
                    <div class="text-muted">Posko yang menyalurkan</div>
                    <div class="fs-3 fw-semibold">{{ number_format($totalPosko) }}</div>
                </div>
            </section>
        </div>
    </div>

    <section class="card border-0 shadow-sm" aria-labelledby="rekap-distribusi-title">
        <div class="card-body">
            <h2 class="h5 mb-3" id="rekap-distribusi-title">Rekap per Posko dan Barang</h2>
            <div class="table-responsive">
                <table class="table table-hover align-middle">
                    <thead>
                        <tr>
                            <th scope="col">Posko</th>
                            <th scope="col">Barang</th>
                            <th scope="col" class="text-end">Total disalurkan</th>
                            <th scope="col" class="text-end">Jumlah catatan</th>
                            <th scope="col">Distribusi terakhir</th>
                        </tr>
                    </thead>
                    <tbody>
                        @forelse ($rekap as $baris)
                            <tr>
                                <td>{{ $baris->nama_posko }}</td>
                                <td>{{ $baris->nama_barang }}</td>
                                <td class="text-end">
                                    {{ number_format($baris->total_disalurkan) }} {{ $baris->satuan }}
                                </td>
                                <td class="text-end">{{ number_format($baris->jumlah_catatan) }}</td>
                                <td>{{ \Illuminate\Support\Carbon::parse($baris->tanggal_terakhir)->format('d/m/Y') }}</td>
                            </tr>
                        @empty
                            <tr>
                                <td colspan="5" class="text-center text-muted py-4">
                                    Belum ada catatan distribusi bantuan.
                                </td>
                            </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
            {{ $rekap->links() }}
        </div>
    </section>
</div>
@endsection
