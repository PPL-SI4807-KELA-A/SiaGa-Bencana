@extends('layouts.guest')

@section('title', 'Pengumuman Darurat - SiaGa Bencana')
@section('menu_aktif', 'pengumuman')

@section('content')
<div class="mx-auto" style="max-width: 820px;">
    <h1 class="h4 fw-bold mb-1">Pengumuman Darurat</h1>
    <p class="text-body-secondary mb-4">Informasi resmi terkini dari BPBD untuk warga terdampak.</p>

    @forelse ($pengumumans as $pengumuman)
        <div class="sg-card p-4 mb-3">
            <div class="d-flex flex-wrap justify-content-between align-items-start gap-2 mb-2">
                <h2 class="h6 fw-bold mb-0">{{ $pengumuman->judul }}</h2>
                <span class="badge {{ \App\Models\Pengumuman::WARNA_KATEGORI[$pengumuman->kategori] ?? 'bg-secondary' }}">
                    {{ $pengumuman->kategori }}
                </span>
            </div>
            <div class="small text-body-secondary mb-2">{{ $pengumuman->tanggal_tayang->format('d/m/Y') }}</div>
            <p class="mb-0">{!! nl2br(e($pengumuman->isi)) !!}</p>
        </div>
    @empty
        <div class="sg-card p-5 text-center text-body-secondary">
            <i class="bi bi-megaphone fs-2 d-block mb-2"></i>
            Belum ada pengumuman saat ini.
        </div>
    @endforelse

    <div class="mt-3">{{ $pengumumans->links('pagination::bootstrap-5') }}</div>
</div>
@endsection