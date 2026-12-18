@extends('layouts.app')
@section('title', 'Distribusi Bantuan')
@section('judul', 'Distribusi Bantuan')
@section('subjudul', 'Catat bantuan yang disalurkan dari stok posko')
@section('menu_aktif', 'distribusi')

@section('content')
<div class="container-fluid py-4">
    @if (session('success'))
        <div class="alert alert-success" role="status">{{ session('success') }}</div>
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

    <section class="card border-0 shadow-sm mb-4" aria-labelledby="form-distribusi-title">
        <div class="card-body">
            <h2 class="h5 mb-3" id="form-distribusi-title">Catat Distribusi</h2>
            <form method="POST" action="{{ route('distribusi-bantuan.store') }}" class="row g-3">
                @csrf

                <div class="col-md-3">
                    <label class="form-label" for="tanggal_distribusi">Tanggal distribusi</label>
                    <input class="form-control @error('tanggal_distribusi') is-invalid @enderror"
                           type="date" id="tanggal_distribusi" name="tanggal_distribusi"
                           value="{{ old('tanggal_distribusi', now()->toDateString()) }}" required>
                    @error('tanggal_distribusi')
                        <div class="invalid-feedback">{{ $message }}</div>
                    @enderror
                </div>

                <div class="col-md-4">
                    <label class="form-label" for="penerima">Penerima atau posko tujuan</label>
                    <input class="form-control @error('penerima') is-invalid @enderror"
                           type="text" id="penerima" name="penerima" maxlength="255"
                           value="{{ old('penerima') }}" required>
                    @error('penerima')
                        <div class="invalid-feedback">{{ $message }}</div>
                    @enderror
                </div>

                <div class="col-md-5">
                    <label class="form-label" for="stok_posko_id">Barang dari stok posko</label>
                    <select class="form-select @error('stok_posko_id') is-invalid @enderror"
                            id="stok_posko_id" name="stok_posko_id" required>
                        <option value="">Pilih barang</option>
                        @foreach ($stokPoskos as $stok)
                            <option value="{{ $stok->id }}" @selected((string) old('stok_posko_id') === (string) $stok->id)>
                                {{ $stok->nama_barang }} — tersedia {{ number_format($stok->jumlah_stok) }} {{ $stok->satuan }}
                            </option>
                        @endforeach
                    </select>
                    @error('stok_posko_id')
                        <div class="invalid-feedback">{{ $message }}</div>
                    @enderror
                    @if ($stokPoskos->isEmpty())
                        <div class="form-text">Belum ada barang dengan stok tersedia di posko ini.</div>
                    @endif
                </div>

                <div class="col-md-4">
                    <label class="form-label" for="permintaan_mendesak_id">Permintaan terkait (opsional)</label>
                    <select class="form-select @error('permintaan_mendesak_id') is-invalid @enderror"
                            id="permintaan_mendesak_id" name="permintaan_mendesak_id">
                        <option value="">Tidak terkait permintaan</option>
                        @foreach ($permintaanMendesaks as $permintaan)
                            <option value="{{ $permintaan->id }}" @selected((string) old('permintaan_mendesak_id') === (string) $permintaan->id)>
                                {{ $permintaan->kode_pelacakan }} — {{ $permintaan->jenis_kebutuhan }}{{ $permintaan->posko ? ' (' . $permintaan->posko . ')' : '' }}
                            </option>
                        @endforeach
                    </select>
                    @error('permintaan_mendesak_id')
                        <div class="invalid-feedback">{{ $message }}</div>
                    @enderror
                    @if (! $permintaanTersedia)
                        <div class="form-text">Daftar permintaan belum tersedia; distribusi tetap bisa dicatat tanpa permintaan.</div>
                    @elseif ($permintaanMendesaks->isEmpty())
                        <div class="form-text">Belum ada permintaan untuk dipilih.</div>
                    @endif
                </div>

                <div class="col-md-3">
                    <label class="form-label" for="jumlah">Jumlah disalurkan</label>
                    <input class="form-control @error('jumlah') is-invalid @enderror"
                           type="number" id="jumlah" name="jumlah" min="1" step="1"
                           value="{{ old('jumlah') }}" required>
                    @error('jumlah')
                        <div class="invalid-feedback">{{ $message }}</div>
                    @enderror
                </div>

                <div class="col-12">
                    <button type="submit" class="btn btn-sg" @disabled($stokPoskos->isEmpty())>
                        Simpan Distribusi
                    </button>
                </div>
            </form>
        </div>
    </section>

    <section class="card border-0 shadow-sm" aria-labelledby="riwayat-distribusi-title">
        <div class="card-body">
            <h2 class="h5 mb-3" id="riwayat-distribusi-title">Riwayat Distribusi Posko</h2>

            <form method="GET" action="{{ route('distribusi-bantuan.index') }}" class="row g-2 align-items-end mb-3">
                <div class="col-lg-4">
                    <label class="form-label" for="cari">Cari penerima, nama, atau kode barang</label>
                    <input class="form-control" type="search" id="cari" name="cari" maxlength="255"
                           value="{{ $filter['cari'] ?? '' }}" placeholder="Contoh: Beras atau Posko Sehat">
                </div>
                <div class="col-lg-3">
                    <label class="form-label" for="filter_stok_posko_id">Barang</label>
                    <select class="form-select" id="filter_stok_posko_id" name="stok_posko_id">
                        <option value="">Semua barang</option>
                        @foreach ($pilihanStok as $stok)
                            <option value="{{ $stok->id }}" @selected((string) ($filter['stok_posko_id'] ?? '') === (string) $stok->id)>
                                {{ $stok->nama_barang }} ({{ $stok->kode_barang }})
                            </option>
                        @endforeach
                    </select>
                </div>
                <div class="col-lg-2">
                    <label class="form-label" for="filter_tanggal_mulai">Dari tanggal</label>
                    <input class="form-control" type="date" id="filter_tanggal_mulai" name="tanggal_mulai"
                           value="{{ $filter['tanggal_mulai'] ?? '' }}">
                </div>
                <div class="col-lg-2">
                    <label class="form-label" for="filter_tanggal_selesai">Sampai tanggal</label>
                    <input class="form-control" type="date" id="filter_tanggal_selesai" name="tanggal_selesai"
                           value="{{ $filter['tanggal_selesai'] ?? '' }}">
                </div>
                <div class="col-lg-1 d-grid">
                    <button type="submit" class="btn btn-sg">Cari</button>
                </div>
                <div class="col-12">
                    <a href="{{ route('distribusi-bantuan.index') }}" class="btn btn-sm btn-outline-secondary">
                        Hapus filter
                    </a>
                </div>
            </form>

            <div class="table-responsive">
                <table class="table table-hover align-middle">
                    <thead>
                        <tr>
                            <th scope="col">Tanggal</th>
                            <th scope="col">Penerima atau posko tujuan</th>
                            <th scope="col">Barang</th>
                            @if ($permintaanTersedia)
                                <th scope="col">Permintaan</th>
                            @endif
                            <th scope="col" class="text-end">Jumlah</th>
                            <th scope="col">Aksi</th>
                        </tr>
                    </thead>
                    <tbody>
                        @forelse ($distribusis as $distribusi)
                            <tr>
                                <td>{{ $distribusi->tanggal_distribusi->format('d/m/Y') }}</td>
                                <td>{{ $distribusi->penerima }}</td>
                                <td>{{ $distribusi->stokPosko?->nama_barang ?? 'Barang tidak tersedia' }}</td>
                                @if ($permintaanTersedia)
                                    <td>{{ $distribusi->permintaanMendesak?->kode_pelacakan ?? '—' }}</td>
                                @endif
                                <td class="text-end">
                                    {{ number_format($distribusi->jumlah) }} {{ $distribusi->stokPosko?->satuan }}
                                </td>
                                <td>
                                    <div class="d-flex gap-1">
                                        <a class="btn btn-sm btn-outline-primary"
                                           href="{{ route('distribusi-bantuan.edit', $distribusi) }}">
                                            Ubah
                                        </a>
                                        <form method="POST"
                                              action="{{ route('distribusi-bantuan.destroy', $distribusi) }}"
                                              onsubmit="return confirm('Hapus catatan ini? Jumlah barang akan dikembalikan ke stok posko.')">
                                            @csrf
                                            @method('DELETE')
                                            <button type="submit" class="btn btn-sm btn-outline-danger">
                                                Hapus
                                            </button>
                                        </form>
                                    </div>
                                </td>
                            </tr>
                        @empty
                            <tr>
                                <td colspan="{{ $permintaanTersedia ? 6 : 5 }}" class="text-center text-muted py-4">
                                    {{ $filter ? 'Tidak ada distribusi yang cocok dengan filter.' : 'Belum ada distribusi bantuan.' }}
                                </td>
                            </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
            {{ $distribusis->links() }}
        </div>
    </section>
</div>
@endsection
