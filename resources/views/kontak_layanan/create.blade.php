@extends('layouts.app')

@section('title', 'Tambah Kontak Layanan')
@section('judul', 'Tambah Kontak Layanan')
@section('subjudul', 'Tambahkan kontak layanan darurat ke daftar')
@section('menu_aktif', 'kontak')

@section('content')
<div class="container-fluid px-0" style="max-width: 820px;">
    <div class="sg-card p-4">
        @include('kontak_layanan._form', [
            'kontak' => null,
            'jenisList' => $jenisList,
            'formAction' => route('kontak-layanan.store'),
            'formMethod' => 'POST',
            'submitLabel' => 'Simpan',
        ])
    </div>
</div>
@endsection