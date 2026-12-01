@extends('layouts.app')

@section('title', 'Dasbor')
@section('menu_aktif', 'dasbor')

@section('content')
<div class="container-fluid px-0">
    <div class="mb-4">
        <h1 class="h3 mb-1">Selamat datang, {{ auth()->user()->name }}</h1>
        <p class="text-body-secondary mb-1">{{ auth()->user()->role }}</p>
        <p class="small text-body-secondary mb-0">Data terkini per {{ $waktuData }}</p>
    </div>

    @if ($poskoTidakTerhubung)
        <div class="alert alert-warning" role="status">Akun Anda belum terhubung ke posko. Hubungi Admin BPBD.</div>
    @else
        <div class="row g-3">
            @foreach ($kartu as $item)
                <div class="col-md-6 col-xl-4">
                    <div class="card h-100 shadow-sm">
                        <div class="card-body d-flex flex-column">
                            <h2 class="h6 card-title text-body-secondary">{{ $item['judul'] }}</h2>
                            <div class="display-6 fw-semibold mb-2" data-metric="{{ str($item['judul'])->slug() }}" data-value="{{ $item['angka'] }}">{{ $item['angka'] }}</div>
                            <p class="card-text small text-body-secondary mb-2">{{ $item['keterangan'] }}</p>

                            @if ($item['badge'])
                                <div class="mb-2"><span class="badge {{ $item['badge']['warna'] }}">{{ $item['badge']['status'] }}</span></div>
                            @endif

                            @if ($item['rincian'])
                                <ul class="small text-body-secondary list-unstyled mb-2">
                                    @foreach ($item['rincian'] as $status => $jumlah)
                                        <li>{{ $status }}: {{ $jumlah }}</li>
                                    @endforeach
                                </ul>
                            @endif

                            @if ($item['url'])
                                <a href="{{ $item['url'] }}" class="link-primary small mt-auto">Lihat</a>
                            @endif
                        </div>
                    </div>
                </div>
            @endforeach
        </div>
    @endif
</div>
@endsection
