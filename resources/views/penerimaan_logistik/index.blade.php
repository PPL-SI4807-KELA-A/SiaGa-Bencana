@extends('layouts.app')
@section('title', 'Penerimaan Logistik')
@section('judul', 'Penerimaan Logistik')
@section('subjudul', 'Catat logistik yang diterima posko dan perbarui stok')
@section('menu_aktif', 'penerimaan')

@section('content')
<div class="container-fluid py-4">
    @if (session('success'))
        <div class="alert alert-success">{{ session('success') }}</div>
    @endif

    @if ($errors->any())
        <div class="alert alert-danger" role="alert">
            <ul class="mb-0">
                @foreach ($errors->all() as $error)
                    <li>{{ $error }}</li>
                @endforeach
            </ul>
        </div>
    @endif

    <section class="card border-0 shadow-sm mb-4" aria-labelledby="form-penerimaan-title">
        <div class="card-body">
            <h2 class="h5 mb-3" id="form-penerimaan-title">Catat Penerimaan</h2>
            <form method="POST" action="{{ route('penerimaan-logistik.store') }}" class="row g-3">
                @csrf
                <div class="col-md-5">
                    <label class="form-label" for="sumber_bantuan_id">Sumber bantuan</label>
                    <select class="form-select @error('sumber_bantuan_id') is-invalid @enderror"
                            id="sumber_bantuan_id" name="sumber_bantuan_id" required>
                        <option value="">Pilih sumber bantuan</option>
                        @foreach ($sumberBantuans as $sumber)
                            <option value="{{ $sumber->id }}" @selected((string) old('sumber_bantuan_id') === (string) $sumber->id)>
                                {{ $sumber->nama }} — {{ ucfirst($sumber->jenis) }}
                            </option>
                        @endforeach
                    </select>
                    @if ($sumberBantuans->isEmpty())
                        <div class="form-text">Belum ada sumber aktif. Tambahkan sumber bantuan terlebih dahulu.</div>
                    @endif
                </div>

                <div class="col-md-5">
                    <label class="form-label" for="stok_posko_id">Barang</label>
                    <select class="form-select @error('stok_posko_id') is-invalid @enderror"
                            id="stok_posko_id" name="stok_posko_id" required>
                        <option value="">Pilih barang di stok posko</option>
                        @foreach ($stokPoskos as $stok)
                            <option value="{{ $stok->id }}" @selected((string) old('stok_posko_id') === (string) $stok->id)>
                                {{ $stok->nama_barang }} — stok saat ini {{ number_format($stok->jumlah_stok) }} {{ $stok->satuan }}
                            </option>
                        @endforeach
                    </select>
                    @if ($stokPoskos->isEmpty())
                        <div class="form-text">Belum ada barang pada stok posko. Tambahkan barang melalui menu Stok Logistik terlebih dahulu.</div>
                    @endif
                </div>

                <div class="col-md-2">
                    <label class="form-label" for="jumlah">Jumlah diterima</label>
                    <input class="form-control @error('jumlah') is-invalid @enderror"
                           type="number" id="jumlah" name="jumlah" min="1" step="1"
                           value="{{ old('jumlah') }}" required>
                </div>

                <div class="col-12">
                    <button type="submit" class="btn btn-sg"
                            @disabled($sumberBantuans->isEmpty() || $stokPoskos->isEmpty())>
                        Simpan Penerimaan
                    </button>
                </div>
            </form>
        </div>
    </section>

    <section class="card border-0 shadow-sm" aria-labelledby="riwayat-penerimaan-title">
        <div class="card-body">
            <h2 class="h5 mb-3" id="riwayat-penerimaan-title">Riwayat Penerimaan</h2>
            <div class="table-responsive">
                <table class="table table-hover align-middle">
                    <thead>
                        <tr>
                            <th scope="col">Waktu</th>
                            <th scope="col">Sumber bantuan</th>
                            <th scope="col">Barang</th>
                            <th scope="col" class="text-end">Jumlah diterima</th>
                            <th scope="col">Aksi</th>
                        </tr>
                    </thead>
                    <tbody>
                        @forelse ($penerimaans as $penerimaan)
                            <tr>
                                <td>{{ $penerimaan->created_at->format('d/m/Y H:i') }}</td>
                                <td>{{ $penerimaan->sumberBantuan?->nama ?? 'Sumber tidak tersedia' }}</td>
                                <td>{{ $penerimaan->stokPosko?->nama_barang ?? 'Barang tidak tersedia' }}</td>
                                <td class="text-end">{{ number_format($penerimaan->jumlah) }} {{ $penerimaan->stokPosko?->satuan }}</td>
                                <td>
                                    <a class="btn btn-sm btn-outline-primary"
                                       href="{{ route('penerimaan-logistik.edit', $penerimaan) }}">
                                        Ubah jumlah
                                    </a>
                                </td>
                            </tr>
                        @empty
                            <tr>
                                <td colspan="5" class="text-center text-muted py-4">Belum ada penerimaan logistik.</td>
                            </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
            {{ $penerimaans->links() }}
        </div>
    </section>
</div>
@endsection
