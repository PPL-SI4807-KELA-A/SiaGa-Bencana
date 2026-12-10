@extends('layouts.app')

@section('title', 'Ubah Kontak Layanan')
@section('judul', 'Ubah Kontak Layanan')
@section('subjudul', 'Perbarui informasi dan status kontak layanan')
@section('menu_aktif', 'kontak')

@section('content')
<div class="container-fluid px-0" style="max-width: 820px;">
    <div class="sg-card p-4">
        @include('kontak_layanan._form', [
            'kontak' => $kontak,
            'jenisList' => $jenisList,
            'formAction' => route('kontak-layanan.update', $kontak),
            'formMethod' => 'PUT',
            'submitLabel' => 'Simpan Perubahan',
        ])
    </div>
</div>
@endsection