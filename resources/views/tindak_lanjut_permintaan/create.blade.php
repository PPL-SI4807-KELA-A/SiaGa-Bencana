@extends('layouts.app')

@section('title', 'Tambah Tindak Lanjut')
@section('judul', 'Tambah Tindak Lanjut')
@section('subjudul', 'Catat prioritas dan status terbaru untuk permintaan.')
@section('menu_aktif', 'tindaklanjut')

@section('content')
<div class="container-fluid px-0">
    <div class="sg-card p-4">
        <form method="POST" action="{{ route('tindak-lanjut-permintaan.store') }}">
            @include('tindak_lanjut_permintaan._form')

            <div class="d-flex gap-2">
                <button type="submit" class="btn btn-sg">Simpan Tindak Lanjut</button>
                <a href="{{ route('tindak-lanjut-permintaan.index') }}" class="btn btn-outline-secondary">Batal</a>
            </div>
        </form>
    </div>
</div>
@endsection
