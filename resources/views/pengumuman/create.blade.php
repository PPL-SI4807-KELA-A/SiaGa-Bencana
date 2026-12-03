@extends('layouts.app')

@section('title', 'Tambah Pengumuman Darurat')
@section('judul', 'Tambah Pengumuman Darurat')
@section('subjudul', 'Buat pengumuman tanggap darurat untuk warga')
@section('menu_aktif', 'pengumuman')

@section('content')
<div class="container-fluid px-0" style="max-width: 820px;">
    <div class="sg-card p-4">
        @include('pengumuman._form', [
            'pengumuman' => null,
            'kategoriList' => $kategoriList,
            'statusList' => $statusList,
            'formAction' => route('pengumuman.store'),
            'formMethod' => 'POST',
            'submitLabel' => 'Simpan',
        ])
    </div>
</div>
@endsection