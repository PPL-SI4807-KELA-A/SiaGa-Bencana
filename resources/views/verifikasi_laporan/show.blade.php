@extends('layouts.app')
@section('title', 'Detail Verifikasi Laporan')
@section('judul', 'Verifikasi Laporan')
@section('subjudul', $laporan->kode_pelacakan)
@section('menu_aktif', 'verifikasi')

@section('content')
@php
    $v = $laporan->verifikasi;
    $status = $v->hasil ?? 'Menunggu Verifikasi';
    $kelas = ['Terverifikasi' => 'bg-success', 'Ditolak' => 'bg-danger'][$status] ?? 'bg-warning text-dark';
@endphp

<a href="{{ route('verifikasi-laporan.index') }}" class="btn btn-sm btn-outline-secondary mb-3">&larr; Kembali</a>

@if(session('success'))<div class="alert alert-success">{{ session('success') }}</div>@endif
@if(session('error'))<div class="alert alert-danger">{{ session('error') }}</div>@endif

<div class="sg-card p-4 mb-3">
    <div class="d-flex justify-content-between align-items-start mb-3">
        <h4 class="mb-0">{{ $laporan->kode_pelacakan }}</h4>
        <span class="badge {{ $kelas }}">{{ $status }}</span>
    </div>

    <dl class="row mb-0">
        <dt class="col-sm-3">Kategori</dt>
        <dd class="col-sm-9">{{ $laporan->kategori->nama ?? '-' }}</dd>

        <dt class="col-sm-3">Waktu kejadian</dt>
        <dd class="col-sm-9">{{ $laporan->waktu_kejadian->format('d/m/Y H:i') }}</dd>

        <dt class="col-sm-3">Desa/kelurahan</dt>
        <dd class="col-sm-9">{{ $laporan->desa_kelurahan }}</dd>

        <dt class="col-sm-3">Lokasi</dt>
        <dd class="col-sm-9">{{ $laporan->lokasi }}</dd>

        @if($laporan->kategori?->isBanjir())
            <dt class="col-sm-3">Ketinggian air</dt>
            <dd class="col-sm-9">{{ $laporan->ketinggian_air ?? '-' }}</dd>
        @endif

        <dt class="col-sm-3">Deskripsi</dt>
        <dd class="col-sm-9">{{ $laporan->deskripsi }}</dd>

        <dt class="col-sm-3">Pelapor</dt>
        <dd class="col-sm-9">{{ $laporan->nama_pelapor ?? '-' }} ({{ $laporan->kontak_pelapor }})</dd>
    </dl>

    @if($laporan->foto)
        <hr>
        <img src="{{ asset('storage/' . $laporan->foto) }}" alt="Foto kejadian"
             class="img-fluid rounded" style="max-height: 350px">
    @endif
</div>

<div class="sg-card p-4">
    <h5 class="mb-3">Hasil Verifikasi</h5>

    @unless($v)
        <p class="text-muted">Laporan ini belum diverifikasi.</p>
    @endunless

    <form action="{{ $v ? route('verifikasi-laporan.update', $laporan) : route('verifikasi-laporan.store', $laporan) }}"
          method="POST">
        @csrf
        @if($v) @method('PUT') @endif

        <div class="mb-3">
            <label class="form-label d-block">Hasil <span class="text-danger">*</span></label>
            @foreach(['Terverifikasi', 'Ditolak'] as $opsi)
                <div class="form-check form-check-inline">
                    <input class="form-check-input" type="radio" name="hasil" id="hasil-{{ $opsi }}"
                           value="{{ $opsi }}" @checked(old('hasil', $v->hasil ?? '') === $opsi)>
                    <label class="form-check-label" for="hasil-{{ $opsi }}">{{ $opsi }}</label>
                </div>
            @endforeach
            @error('hasil')<div class="text-danger small">{{ $message }}</div>@enderror
        </div>

        <div class="mb-3" id="wrap-prioritas">
            <label class="form-label d-block">Prioritas kejadian</label>
            @foreach(['Tinggi', 'Sedang', 'Rendah'] as $opsi)
                <div class="form-check form-check-inline">
                    <input class="form-check-input" type="radio" name="prioritas" id="prioritas-{{ $opsi }}"
                           value="{{ $opsi }}" @checked(old('prioritas', $v->prioritas ?? '') === $opsi)>
                    <label class="form-check-label" for="prioritas-{{ $opsi }}">{{ $opsi }}</label>
                </div>
            @endforeach
            @error('prioritas')<div class="text-danger small">{{ $message }}</div>@enderror
        </div>

        <div class="mb-3" id="wrap-alasan">
            <label class="form-label">Alasan penolakan <span class="text-danger">*</span></label>
            <textarea name="alasan" rows="3" class="form-control @error('alasan') is-invalid @enderror">{{ old('alasan', $v->alasan ?? '') }}</textarea>
            <small class="text-muted">Wajib diisi jika laporan ditolak dan dapat dilihat pelapor.</small>
            @error('alasan')<div class="invalid-feedback d-block">{{ $message }}</div>@enderror
        </div>

        <div class="mb-3">
            <label class="form-label">Catatan internal</label>
            <textarea name="catatan_internal" rows="3" class="form-control @error('catatan_internal') is-invalid @enderror">{{ old('catatan_internal', $v->catatan_internal ?? '') }}</textarea>
            <small class="text-muted">Tidak ditampilkan kepada Warga/Pelapor.</small>
            @error('catatan_internal')<div class="invalid-feedback d-block">{{ $message }}</div>@enderror
        </div>

        <button type="submit" class="btn btn-sg">{{ $v ? 'Simpan Perubahan' : 'Simpan Hasil Verifikasi' }}</button>
    </form>

    @if($v)
        <form action="{{ route('verifikasi-laporan.destroy', $laporan) }}" method="POST" class="mt-3"
              onsubmit="return confirm('Batalkan verifikasi? Laporan kembali ke Menunggu Verifikasi.')">
            @csrf
            @method('DELETE')
            <button type="submit" class="btn btn-outline-danger">Batalkan Verifikasi</button>
        </form>
    @endif
</div>

<script>
    (function () {
        var prioritas = document.getElementById('wrap-prioritas');
        var alasan = document.getElementById('wrap-alasan');

        function ubah() {
            var dipilih = document.querySelector('input[name="hasil"]:checked');
            var hasil = dipilih ? dipilih.value : '';
            prioritas.style.display = hasil === 'Terverifikasi' ? '' : 'none';
            alasan.style.display = hasil === 'Ditolak' ? '' : 'none';
        }

        document.querySelectorAll('input[name="hasil"]').forEach(function (r) {
            r.addEventListener('change', ubah);
        });
        ubah();
    })();
</script>
@endsection