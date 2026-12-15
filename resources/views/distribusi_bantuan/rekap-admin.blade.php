@extends('layouts.app')
@section('title', 'Rekap Distribusi Bantuan')
@section('judul', 'Rekap Distribusi Bantuan')
@section('subjudul', 'Ringkasan barang yang disalurkan oleh seluruh posko')
@section('menu_aktif', 'distribusi')

@section('content')
<div class="container-fluid py-4">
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
