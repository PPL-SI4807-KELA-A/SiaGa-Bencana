@extends('layouts.app')
@section('title', 'Verifikasi Laporan')
@section('judul', 'Verifikasi Laporan')
@section('subjudul', $jumlah['menunggu'] . ' laporan menunggu verifikasi')
@section('menu_aktif', 'verifikasi')

@section('content')
@if(session('success'))<div class="alert alert-success">{{ session('success') }}</div>@endif
@if(session('error'))<div class="alert alert-danger">{{ session('error') }}</div>@endif

@php $tabs = ['menunggu' => 'Menunggu', 'terverifikasi' => 'Terverifikasi', 'ditolak' => 'Ditolak']; @endphp

<ul class="nav nav-pills mb-3">
    @foreach($tabs as $kunci => $nama)
        <li class="nav-item">
            <a class="nav-link {{ $tab === $kunci ? 'active' : '' }}"
               href="{{ route('verifikasi-laporan.index', ['tab' => $kunci]) }}">
                {{ $nama }} ({{ $jumlah[$kunci] }})
            </a>
        </li>
    @endforeach
</ul>

<form method="GET" action="{{ route('verifikasi-laporan.index') }}" class="row g-2 mb-3">
    <input type="hidden" name="tab" value="{{ $tab }}">
    <div class="col-md-5">
        <input type="text" name="q" value="{{ $cari }}" class="form-control" placeholder="Cari kode atau desa">
    </div>
    <div class="col-auto"><button type="submit" class="btn btn-sg">Cari</button></div>
</form>

<div class="sg-card p-3">
    <table class="table table-striped align-middle mb-0">
        <thead>
            <tr>
                <th>Kode</th><th>Kategori</th><th>Desa/Kelurahan</th>
                <th>Waktu Kejadian</th><th>Status</th><th>Prioritas</th><th>Aksi</th>
            </tr>
        </thead>
        <tbody>
        @forelse($laporan as $l)
            @php
                $v = $l->verifikasi;
                $status = $v->hasil ?? 'Menunggu Verifikasi';
                $kelas = ['Terverifikasi' => 'bg-success', 'Ditolak' => 'bg-danger'][$status] ?? 'bg-warning text-dark';
            @endphp
            <tr>
                <td>{{ $l->kode_pelacakan }}</td>
                <td>{{ $l->kategori->nama ?? '-' }}</td>
                <td>{{ $l->desa_kelurahan }}</td>
                <td>{{ $l->waktu_kejadian->format('d/m/Y H:i') }}</td>
                <td><span class="badge {{ $kelas }}">{{ $status }}</span></td>
                <td>{{ $v->prioritas ?? '-' }}</td>
                <td>
                    <a href="{{ route('verifikasi-laporan.show', $l) }}" class="btn btn-sm btn-sg">
                        {{ $v ? 'Lihat' : 'Verifikasi' }}
                    </a>
                </td>
            </tr>
        @empty
            <tr><td colspan="7" class="text-center text-muted">Tidak ada laporan.</td></tr>
        @endforelse
        </tbody>
    </table>
</div>

<div class="mt-3">{{ $laporan->links() }}</div>
@endsection