@extends('layouts.app')
@section('title', 'Ubah Distribusi Bantuan')
@section('judul', 'Ubah Distribusi Bantuan')
@section('subjudul', 'Perbarui catatan dan sesuaikan stok posko')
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

    <section class="card border-0 shadow-sm" aria-labelledby="ubah-distribusi-title">
        <div class="card-body">
            <h2 class="h5 mb-3" id="ubah-distribusi-title">Perbarui Catatan Distribusi</h2>
            <p class="text-muted">
                Stok akan dihitung ulang saat disimpan. Jika jumlah atau barang berubah, sistem akan
                mengembalikan stok pada catatan lama dan mengurangi stok barang yang dipilih.
            </p>

            <form method="POST" action="{{ route('distribusi-bantuan.update', $distribusi) }}" class="row g-3">
                @csrf
                @method('PUT')

                <div class="col-md-3">
                    <label class="form-label" for="tanggal_distribusi">Tanggal distribusi</label>
                    <input class="form-control @error('tanggal_distribusi') is-invalid @enderror"
                           type="date" id="tanggal_distribusi" name="tanggal_distribusi"
                           value="{{ old('tanggal_distribusi', $distribusi->tanggal_distribusi->toDateString()) }}" required>
                    @error('tanggal_distribusi')
                        <div class="invalid-feedback">{{ $message }}</div>
                    @enderror
                </div>

                <div class="col-md-4">
                    <label class="form-label" for="penerima">Penerima atau posko tujuan</label>
                    <input class="form-control @error('penerima') is-invalid @enderror"
                           type="text" id="penerima" name="penerima" maxlength="255"
                           value="{{ old('penerima', $distribusi->penerima) }}" required>
                    @error('penerima')
                        <div class="invalid-feedback">{{ $message }}</div>
                    @enderror
                </div>

                <div class="col-md-5">
                    <label class="form-label" for="stok_posko_id">Barang dari stok posko</label>
                    <select class="form-select @error('stok_posko_id') is-invalid @enderror"
                            id="stok_posko_id" name="stok_posko_id" required>
                        @foreach ($stokPoskos as $stok)
                            @php
                                $stokTerpilih = (string) old('stok_posko_id', $distribusi->stok_posko_id) === (string) $stok->id;
                                $stokDapatDisalurkan = (int) $stok->jumlah_stok
                                    + ($stokTerpilih ? (int) $distribusi->jumlah : 0);
                            @endphp
                            <option value="{{ $stok->id }}" @selected($stokTerpilih)>
                                {{ $stok->nama_barang }} — tersedia {{ number_format($stokDapatDisalurkan) }} {{ $stok->satuan }}
                            </option>
                        @endforeach
                    </select>
                    @error('stok_posko_id')
                        <div class="invalid-feedback">{{ $message }}</div>
                    @enderror
                </div>

                <div class="col-md-4">
                    <label class="form-label" for="permintaan_mendesak_id">Permintaan terkait (opsional)</label>
                    <select class="form-select @error('permintaan_mendesak_id') is-invalid @enderror"
                            id="permintaan_mendesak_id" name="permintaan_mendesak_id">
                        <option value="">Tidak terkait permintaan</option>
                        @foreach ($permintaanMendesaks as $permintaan)
                            <option value="{{ $permintaan->id }}"
                                @selected((string) old('permintaan_mendesak_id', $distribusi->permintaan_mendesak_id) === (string) $permintaan->id)>
                                {{ $permintaan->kode_pelacakan }} — {{ $permintaan->jenis_kebutuhan }}{{ $permintaan->posko ? ' (' . $permintaan->posko . ')' : '' }}
                            </option>
                        @endforeach
                    </select>
                    @error('permintaan_mendesak_id')
                        <div class="invalid-feedback">{{ $message }}</div>
                    @enderror
                    @if (! $permintaanTersedia)
                        <div class="form-text">Daftar permintaan belum tersedia; catatan tetap bisa diperbarui tanpa permintaan.</div>
                    @endif
                </div>

                <div class="col-md-3">
                    <label class="form-label" for="jumlah">Jumlah disalurkan</label>
                    <input class="form-control @error('jumlah') is-invalid @enderror"
                           type="number" id="jumlah" name="jumlah" min="1" step="1"
                           value="{{ old('jumlah', $distribusi->jumlah) }}" required>
                    @error('jumlah')
                        <div class="invalid-feedback">{{ $message }}</div>
                    @enderror
                </div>

                <div class="col-12 d-flex gap-2">
                    <button type="submit" class="btn btn-sg">Simpan Perubahan</button>
                    <a href="{{ route('distribusi-bantuan.index') }}" class="btn btn-outline-secondary">Batal</a>
                </div>
            </form>
        </div>
    </section>
</div>
@endsection
