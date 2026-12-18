@extends('layouts.app')

@section('title', 'Kontak Darurat')
@section('judul', 'Kontak Darurat')
@section('subjudul', $pengungsi->nama)
@section('menu_aktif', 'pengungsi')

@php
    $editId = old('_kontak_id');
    $bukaModal = $bisaKelola && $errors->any() && $editId !== null;
    $modalEdit = $bukaModal && $editId !== 'baru';
    $formAction = $modalEdit ? route('kontak-darurat.update', $editId) : route('kontak-darurat.store', $pengungsi);
@endphp

@push('styles')
<style>
    .kontak-page .stat-label { font-size: .6875rem; color: var(--sg-muted); }
    .kontak-page .table thead th { font-size: .68rem; letter-spacing: .06em; text-transform: uppercase; color: var(--sg-muted); font-weight: 600; background: #FAF6EE; }
    .kontak-page .btn-icon { width: 32px; height: 32px; padding: 0; display: inline-flex; align-items: center; justify-content: center; border: 1px solid var(--sg-card-border); background: #fff; color: var(--sg-accent); border-radius: 8px; }
    .kontak-page .btn-icon:hover { background: #F5EBDD; }
    .kontak-page .btn-icon.danger { color: #B3412F; }
    .kontak-page .nav-tabs { border-bottom: 1px solid var(--sg-card-border); }
    .kontak-page .nav-tabs .nav-link { color: var(--sg-muted); border: 0; border-bottom: 2px solid transparent; border-radius: 0; padding: .7rem 1rem; }
    .kontak-page .nav-tabs .nav-link.active { color: var(--sg-accent); border-bottom-color: var(--sg-accent); background: transparent; font-weight: 600; }
</style>
@endpush

@section('content')
<div class="container-fluid px-0 kontak-page" style="max-width: 1200px;">
    @if (session('success'))
        <div class="alert alert-success alert-dismissible fade show" role="status">
            {{ session('success') }}
            <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Tutup"></button>
        </div>
    @endif

    <div class="sg-card p-3 mb-3">
        <a href="{{ route('pengungsi.index') }}" class="text-decoration-none small"><i class="bi bi-arrow-left me-1"></i>Kembali ke Data Pengungsi</a>
        <h2 class="fs-5 fw-bold mt-2 mb-1">{{ $pengungsi->nama }}</h2>
        <div class="stat-label">{{ $pengungsi->jenis_kelamin }} &middot; {{ $pengungsi->kelompok_usia }} &middot; {{ $namaPosko }}</div>
        <div class="stat-label">{{ $pengungsi->alamat_asal }}</div>
    </div>

    <ul class="nav nav-tabs mb-3">
        <li class="nav-item">
            <a class="nav-link" href="{{ route('kondisi-medis.index', $pengungsi) }}">Kondisi Medis</a>
        </li>
        <li class="nav-item">
            <a class="nav-link active" aria-current="page" href="{{ route('kontak-darurat.index', $pengungsi) }}">Kontak Darurat</a>
        </li>
    </ul>

    <div class="sg-card overflow-hidden">
        <div class="p-3 d-flex flex-wrap align-items-center justify-content-between gap-3">
            <h2 class="fs-6 fw-bold mb-0">Kontak Keluarga yang Dapat Dihubungi</h2>
            @if ($bisaKelola)
                <button type="button" id="btnTambahKontak" class="btn btn-sg" data-bs-toggle="modal" data-bs-target="#modalKontak">
                    <i class="bi bi-plus-lg me-1"></i>Tambah Kontak
                </button>
            @endif
        </div>

        @if ($kontak->isEmpty())
            <div class="text-center text-body-secondary py-5 border-top">
                <i class="bi bi-telephone fs-2 d-block mb-2"></i>
                Belum ada kontak darurat.
            </div>
        @else
            <div class="table-responsive border-top">
                <table class="table table-hover align-middle mb-0">
                    <thead>
                        <tr>
                            <th>Nama Kontak</th>
                            <th>Hubungan</th>
                            <th>Nomor Telepon</th>
                            @if ($bisaKelola)<th class="text-end">Aksi</th>@endif
                        </tr>
                    </thead>
                    <tbody>
                        @foreach ($kontak as $item)
                            <tr>
                                <td class="fw-semibold">{{ $item->nama_kontak }}</td>
                                <td>{{ $item->hubungan }}</td>
                                <td><a href="tel:{{ $item->no_telepon }}" class="text-decoration-none">{{ $item->no_telepon }}</a></td>
                                @if ($bisaKelola)
                                    <td class="text-end text-nowrap">
                                        <button type="button" class="btn-icon" data-bs-toggle="modal" data-bs-target="#modalKontak"
                                                data-update-url="{{ route('kontak-darurat.update', $item) }}"
                                                data-id="{{ $item->id }}"
                                                data-nama="{{ $item->nama_kontak }}"
                                                data-hubungan="{{ $item->hubungan }}"
                                                data-telepon="{{ $item->no_telepon }}"
                                                aria-label="Ubah kontak {{ $item->nama_kontak }}"><i class="bi bi-pencil"></i></button>
                                        <button type="button" class="btn-icon danger" data-bs-toggle="modal" data-bs-target="#modalHapusKontak"
                                                data-delete-url="{{ route('kontak-darurat.destroy', $item) }}"
                                                data-nama="{{ $item->nama_kontak }}"
                                                aria-label="Hapus kontak {{ $item->nama_kontak }}"><i class="bi bi-trash"></i></button>
                                    </td>
                                @endif
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
            <div class="p-3 border-top d-flex flex-wrap align-items-center justify-content-between gap-2">
                <div class="stat-label">Menampilkan {{ $kontak->firstItem() }}–{{ $kontak->lastItem() }} dari {{ $kontak->total() }} kontak</div>
                <div>{{ $kontak->links('pagination::bootstrap-5') }}</div>
            </div>
        @endif
    </div>
</div>

@if ($bisaKelola)
<div class="modal fade" id="modalKontak" tabindex="-1" aria-labelledby="judulModalKontak" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered">
        <form method="POST" id="formKontak" action="{{ $formAction }}" class="modal-content border-0" style="border-radius: 14px; overflow: hidden;">
            @csrf
            <input type="hidden" name="_method" id="inputMethod" value="{{ $modalEdit ? 'PUT' : 'POST' }}">
            <input type="hidden" name="_kontak_id" id="inputId" value="{{ $modalEdit ? $editId : 'baru' }}">
            <div class="modal-header">
                <h2 class="modal-title fs-5 fw-bold" id="judulModalKontak"><i class="bi bi-telephone-plus me-2"></i><span id="teksJudul">{{ $modalEdit ? 'Ubah Kontak Darurat' : 'Tambah Kontak Darurat' }}</span></h2>
                <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Tutup"></button>
            </div>

            <div class="modal-body">
                <div class="mb-3">
                    <label for="nama_kontak" class="form-label fw-semibold">Nama kontak <span class="text-danger">*</span></label>
                    <input id="nama_kontak" name="nama_kontak" type="text" maxlength="100" placeholder="Nama keluarga yang dapat dihubungi" value="{{ old('nama_kontak') }}" class="form-control @error('nama_kontak') is-invalid @enderror" required>
                    @error('nama_kontak') <div class="invalid-feedback">{{ $message }}</div> @enderror
                </div>

                <div class="mb-3">
                    <label for="hubungan" class="form-label fw-semibold">Hubungan <span class="text-danger">*</span></label>
                    <input id="hubungan" name="hubungan" type="text" list="daftarHubungan" maxlength="50" placeholder="Pilih atau ketik hubungan" value="{{ old('hubungan') }}" class="form-control @error('hubungan') is-invalid @enderror" required>
                    <datalist id="daftarHubungan">
                        @foreach ($sarankanHubungan as $hubungan)
                            <option value="{{ $hubungan }}">
                        @endforeach
                    </datalist>
                    @error('hubungan') <div class="invalid-feedback">{{ $message }}</div> @enderror
                </div>

                <div>
                    <label for="no_telepon" class="form-label fw-semibold">Nomor telepon <span class="text-danger">*</span></label>
                    <input id="no_telepon" name="no_telepon" type="tel" inputmode="numeric" maxlength="13" placeholder="10 sampai 13 digit angka" value="{{ old('no_telepon') }}" class="form-control @error('no_telepon') is-invalid @enderror" required>
                    @error('no_telepon')
                        <div class="invalid-feedback">{{ $message }}</div>
                    @else
                        <div class="form-text">Hanya angka, tanpa spasi atau tanda hubung.</div>
                    @enderror
                </div>
            </div>

            <div class="modal-footer modal-footer-soft">
                <button type="button" class="btn btn-outline-secondary" data-bs-dismiss="modal">Batal</button>
                <button type="submit" class="btn btn-sg"><i class="bi bi-check2 me-1"></i>Simpan Kontak</button>
            </div>
        </form>
    </div>
</div>

<div class="modal fade" id="modalHapusKontak" tabindex="-1" aria-labelledby="judulModalHapusKontak" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered">
        <div class="modal-content">
            <div class="modal-header">
                <h2 class="modal-title fs-5" id="judulModalHapusKontak">Hapus Kontak Darurat</h2>
                <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Tutup"></button>
            </div>
            <div class="modal-body">
                Hapus kontak <strong id="namaHapusKontak"></strong>? Tindakan ini tidak dapat dibatalkan.
            </div>
            <div class="modal-footer">
                <button type="button" class="btn btn-outline-secondary" data-bs-dismiss="modal">Batal</button>
                <form method="POST" id="formHapusKontak" action="#">
                    @csrf
                    @method('DELETE')
                    <button type="submit" class="btn btn-danger">Ya, Hapus</button>
                </form>
            </div>
        </div>
    </div>
</div>
@endif
@endsection

@push('scripts')
@if ($bisaKelola)
<script>
    (function () {
        const modalEl = document.getElementById('modalKontak');
        const form = document.getElementById('formKontak');
        const storeUrl = @json(route('kontak-darurat.store', $pengungsi));
        let bukaKarenaError = @json($bukaModal);

        function isi(data) {
            form.elements.nama_kontak.value = data.nama || '';
            form.elements.hubungan.value = data.hubungan || '';
            form.elements.no_telepon.value = data.telepon || '';
        }

        modalEl.addEventListener('show.bs.modal', function (event) {
            if (bukaKarenaError) {
                bukaKarenaError = false;
                return;
            }

            const tombol = event.relatedTarget;
            const edit = tombol && tombol.dataset.updateUrl;
            document.getElementById('teksJudul').textContent = edit ? 'Ubah Kontak Darurat' : 'Tambah Kontak Darurat';
            document.getElementById('inputMethod').value = edit ? 'PUT' : 'POST';
            document.getElementById('inputId').value = edit ? tombol.dataset.id : 'baru';
            form.action = edit ? tombol.dataset.updateUrl : storeUrl;
            isi(edit ? {
                nama: tombol.dataset.nama,
                hubungan: tombol.dataset.hubungan,
                telepon: tombol.dataset.telepon,
            } : {});
        });

        document.getElementById('modalHapusKontak').addEventListener('show.bs.modal', function (event) {
            document.getElementById('formHapusKontak').action = event.relatedTarget.dataset.deleteUrl;
            document.getElementById('namaHapusKontak').textContent = event.relatedTarget.dataset.nama;
        });

        if (bukaKarenaError) {
            new bootstrap.Modal(modalEl).show();
        }
    })();
</script>
@endif
@endpush
