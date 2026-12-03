@extends('layouts.app')

@section('title', 'Ubah Pengumuman Darurat')
@section('judul', 'Ubah Pengumuman Darurat')
@section('subjudul', 'Perbarui isi dan status pengumuman')
@section('menu_aktif', 'pengumuman')

@section('content')
<div class="container-fluid px-0" style="max-width: 820px;">
    <div class="sg-card p-4">
        @include('pengumuman._form', [
            'pengumuman' => $pengumuman,
            'kategoriList' => $kategoriList,
            'statusList' => $statusList,
            'formAction' => route('pengumuman.update', $pengumuman),
            'formMethod' => 'PUT',
            'submitLabel' => 'Simpan Perubahan',
        ])
    </div>
</div>
@endsection