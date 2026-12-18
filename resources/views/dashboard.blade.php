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

        <section class="mt-4" aria-labelledby="judul-tindak-lanjut">
            <h2 id="judul-tindak-lanjut" class="h4 mb-3">Perlu Ditindaklanjuti</h2>
            <div class="row g-3">
                @foreach ($daftarTindakLanjut as $daftar)
                    <div class="col-12 col-xl-6">
                        <div class="card h-100" data-list="{{ $daftar['key'] }}">
                            <div class="card-header bg-body">
                                <h3 class="h6 mb-0">{{ $daftar['judul'] }}</h3>
                            </div>

                            @if (! $daftar['tersedia'])
                                <ul class="list-group list-group-flush">
                                    <li class="list-group-item text-body-secondary">Belum tersedia</li>
                                </ul>
                            @elseif (count($daftar['items']) === 0)
                                <ul class="list-group list-group-flush">
                                    <li class="list-group-item text-body-secondary">{{ $daftar['pesanKosong'] }}</li>
                                </ul>
                            @else
                                <div class="table-responsive">
                                    <table class="table table-sm table-hover align-middle mb-0">
                                        <thead>
                                            <tr>
                                                @foreach ($daftar['kolom'] as $kolom)
                                                    <th scope="col">{{ $kolom }}</th>
                                                @endforeach
                                            </tr>
                                        </thead>
                                        <tbody>
                                            @foreach ($daftar['items'] as $item)
                                                <tr data-list-row="{{ $daftar['key'] }}">
                                                    @foreach ($item['cells'] as $cell)
                                                        <td>
                                                            @if (isset($cell['badge']))
                                                                <span class="badge {{ $cell['badge'] }}">{{ $cell['text'] }}</span>
                                                            @else
                                                                {{ $cell['text'] }}
                                                            @endif
                                                        </td>
                                                    @endforeach
                                                </tr>
                                            @endforeach
                                        </tbody>
                                    </table>
                                </div>
                            @endif

                            @if ($daftar['url'])
                                <div class="card-footer bg-body">
                                    <a href="{{ $daftar['url'] }}" class="link-primary small">Lihat semua</a>
                                </div>
                            @endif
                        </div>
                    </div>
                @endforeach
            </div>
        </section>
    @endif
</div>
@endsection
