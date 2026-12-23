@extends('layouts.app')

@section('title', 'Ubah Tindak Lanjut')
@section('judul', 'Ubah Tindak Lanjut')
@section('subjudul', 'Hanya tindak lanjut terakhir yang dapat diubah.')
@section('menu_aktif', 'tindaklanjut')

@section('content')
<div class="container-fluid px-0">
    <div class="sg-card p-4">
        <form method="POST" action="{{ route('tindak-lanjut-permintaan.update', $tindakLanjut) }}">
            @csrf
            @method('PUT')
            @include('tindak_lanjut_permintaan._form')

            <div class="d-flex gap-2">
                <button type="submit" class="btn btn-sg">Simpan Perubahan</button>
                <a href="{{ route('tindak-lanjut-permintaan.index') }}" class="btn btn-outline-secondary">Batal</a>
            </div>
        </form>
    </div>
</div>
@endsection
