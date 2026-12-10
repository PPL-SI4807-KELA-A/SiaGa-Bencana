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

    @if($v)
        <dl class="row mb-0">
            <dt class="col-sm-3">Hasil</dt>
            <dd class="col-sm-9">{{ $v->hasil }}</dd>

            <dt class="col-sm-3">Prioritas</dt>
            <dd class="col-sm-9">{{ $v->prioritas ?? '-' }}</dd>

            @if($v->hasil === 'Ditolak')
                <dt class="col-sm-3">Alasan penolakan</dt>
                <dd class="col-sm-9">{{ $v->alasan }}</dd>
            @endif

            <dt class="col-sm-3">Catatan internal</dt>
            <dd class="col-sm-9">{{ $v->catatan_internal ?? '-' }}</dd>
        </dl>
    @else
        <p class="text-muted mb-0">Laporan ini belum diverifikasi.</p>
    @endif
</div>
@endsection