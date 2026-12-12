@extends('layouts.app')
@section('title', 'Ubah Penerimaan Logistik')
@section('judul', 'Ubah Penerimaan Logistik')
@section('subjudul', 'Perbarui jumlah yang diterima dan sesuaikan stok posko')
@section('menu_aktif', 'penerimaan')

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

    <section class="card border-0 shadow-sm" aria-labelledby="edit-penerimaan-title">
        <div class="card-body">
            <h2 class="h5 mb-3" id="edit-penerimaan-title">Ubah Jumlah Penerimaan</h2>

            <dl class="row">
                <dt class="col-sm-3">Sumber bantuan</dt>
                <dd class="col-sm-9">{{ $penerimaan->sumberBantuan?->nama ?? 'Sumber tidak tersedia' }}</dd>
                <dt class="col-sm-3">Barang</dt>
                <dd class="col-sm-9">{{ $penerimaan->stokPosko?->nama_barang ?? 'Barang tidak tersedia' }}</dd>
                <dt class="col-sm-3">Stok saat ini</dt>
                <dd class="col-sm-9">
                    {{ number_format($penerimaan->stokPosko?->jumlah_stok ?? 0) }}
                    {{ $penerimaan->stokPosko?->satuan }}
                </dd>
            </dl>

            <form method="POST" action="{{ route('penerimaan-logistik.update', $penerimaan) }}" class="row g-3">
                @csrf
                @method('PUT')
                <div class="col-md-4">
                    <label class="form-label" for="jumlah">Jumlah diterima</label>
                    <input class="form-control @error('jumlah') is-invalid @enderror"
                           type="number" id="jumlah" name="jumlah" min="1" max="4294967295" step="1"
                           value="{{ old('jumlah', $penerimaan->jumlah) }}" required>
                    @error('jumlah')
                        <div class="invalid-feedback">{{ $message }}</div>
                    @enderror
                    <div class="form-text">Jika jumlah dikurangi, stok hanya dapat disesuaikan selama barangnya belum digunakan.</div>
                </div>
                <div class="col-12">
                    <button type="submit" class="btn btn-sg">Simpan Perubahan</button>
                    <a href="{{ route('penerimaan-logistik.index') }}" class="btn btn-outline-secondary">Batal</a>
                </div>
            </form>
        </div>
    </section>
</div>
@endsection
