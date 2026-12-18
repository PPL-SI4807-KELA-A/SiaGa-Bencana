@extends('layouts.app')

@section('title', 'Kondisi Medis')
@section('judul', 'Kondisi Medis')
@section('subjudul', $pengungsi->nama)
@section('menu_aktif', 'pengungsi')

@php
    $editId = old('_catatan_id');
    $bukaModal = $bisaKelola && $errors->any() && $editId !== null;
    $modalEdit = $bukaModal && $editId !== 'baru';
    $formAction = $modalEdit ? route('kondisi-medis.update', $editId) : route('kondisi-medis.store', $pengungsi);
    $warna = \App\Models\KondisiMedis::WARNA;
    $hariIni = now()->format('Y-m-d');
@endphp

@push('styles')
<style>
    .kondisi-page .stat-label { font-size: .6875rem; color: var(--sg-muted); }
    .kondisi-page .pill { display: inline-flex; align-items: center; gap: .3rem; padding: .2rem .65rem; border-radius: 999px; font-size: .72rem; font-weight: 600; white-space: nowrap; }
    .kondisi-page .pill::before { content: ''; width: 6px; height: 6px; border-radius: 50%; background: currentColor; }
    .pill-aktif { background: #E6EFDD; color: #3F6B2B; }
    .pill-warn { background: #FBEFD5; color: #9A6408; }
    .pill-berat { background: #FBE9E6; color: #8E2F20; }
    .pill-muted { background: #ECE7E0; color: #6B5F55; }
    .kondisi-page .table thead th { font-size: .68rem; letter-spacing: .06em; text-transform: uppercase; color: var(--sg-muted); font-weight: 600; background: #FAF6EE; }
    .kondisi-page .teks-panjang { white-space: pre-line; word-break: break-word; }
    .kondisi-page .btn-icon { width: 32px; height: 32px; padding: 0; display: inline-flex; align-items: center; justify-content: center; border: 1px solid var(--sg-card-border); background: #fff; color: var(--sg-accent); border-radius: 8px; }
    .kondisi-page .btn-icon:hover { background: #F5EBDD; }
    .kondisi-page .btn-icon.danger { color: #B3412F; }
    .kondisi-page .form-control, .kondisi-page .form-select, .modal .form-control, .modal .form-select { border-color: #E6D8C3; border-radius: 8px; }
    .modal .form-control:focus, .modal .form-select:focus { border-color: var(--sg-tan); box-shadow: 0 0 0 .2rem rgba(201, 162, 122, .25); }
    .modal .btn-tingkat { border: 1px solid #E6D8C3; color: var(--sg-text); font-weight: 600; font-size: .8125rem; border-radius: 8px; }
    .modal .btn-check:checked + .btn-tingkat { background: var(--sg-accent); border-color: var(--sg-accent); color: #fff; }
    .modal-footer-soft { background: #FAF6EE; border-top: 1px solid var(--sg-card-border); }
    .kondisi-page .nav-tabs { border-bottom: 1px solid var(--sg-card-border); }
    .kondisi-page .nav-tabs .nav-link { color: var(--sg-muted); border: 0; border-bottom: 2px solid transparent; border-radius: 0; padding: .7rem 1rem; }
    .kondisi-page .nav-tabs .nav-link.active { color: var(--sg-accent); border-bottom-color: var(--sg-accent); background: transparent; font-weight: 600; }
</style>
@endpush

@section('content')
<div class="container-fluid px-0 kondisi-page" style="max-width: 1200px;">
    @if (session('success'))
        <div class="alert alert-success alert-dismissible fade show" role="status">
            {{ session('success') }}
            <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Tutup"></button>
        </div>
    @endif

    {{-- IDENTITAS PENGUNGSI + KONDISI TERKINI --}}
    <div class="sg-card p-3 mb-3">
        <div class="d-flex flex-wrap justify-content-between align-items-start gap-3">
            <div>
                <a href="{{ route('pengungsi.index') }}" class="text-decoration-none small"><i class="bi bi-arrow-left me-1"></i>Kembali ke Data Pengungsi</a>
                <h2 class="fs-5 fw-bold mt-2 mb-1">{{ $pengungsi->nama }}</h2>
                <div class="stat-label">{{ $pengungsi->jenis_kelamin }} &middot; {{ $pengungsi->kelompok_usia }} &middot; {{ $namaPosko }}</div>
                <div class="stat-label">{{ $pengungsi->alamat_asal }}</div>
            </div>
            <div class="text-md-end">
                <div class="stat-label mb-1">Kondisi terkini</div>
                @if ($terkini)
                    <span class="pill {{ $warna[$terkini->tingkat_kondisi] ?? 'pill-muted' }}">{{ $terkini->tingkat_kondisi }}</span>
                    <div class="stat-label mt-1">Diperiksa {{ \Carbon\Carbon::parse($terkini->tanggal_periksa)->format('d/m/Y') }}</div>
                @else
                    <span class="pill pill-muted">Belum ada catatan</span>
                @endif
            </div>
        </div>
    </div>

    <ul class="nav nav-tabs mb-3">
        <li class="nav-item">
            <a class="nav-link active" aria-current="page" href="{{ route('kondisi-medis.index', $pengungsi) }}">Kondisi Medis</a>
        </li>
        <li class="nav-item">
            <a class="nav-link" href="{{ route('kontak-darurat.index', $pengungsi) }}">Kontak Darurat</a>
        </li>
    </ul>

    {{-- RIWAYAT PEMERIKSAAN --}}
    <div class="sg-card overflow-hidden">
        <div class="p-3 d-flex flex-wrap align-items-center justify-content-between gap-3">
            <h2 class="fs-6 fw-bold mb-0">Riwayat Pemeriksaan</h2>
            @if ($bisaKelola)
                <button type="button" id="btnTambahCatatan" class="btn btn-sg" data-bs-toggle="modal" data-bs-target="#modalKondisi">
                    <i class="bi bi-plus-lg me-1"></i>Tambah Catatan
                </button>
            @endif
        </div>

        @if ($catatan->isEmpty())
            <div class="text-center text-body-secondary py-5 border-top">
                <i class="bi bi-clipboard2-pulse fs-2 d-block mb-2"></i>
                Belum ada catatan pemeriksaan.
            </div>
        @else
            <div class="table-responsive border-top">
                <table class="table table-hover align-middle mb-0">
                    <thead>
                        <tr>
                            <th>Tanggal</th>
                            <th>Keluhan</th>
                            <th>Tingkat</th>
                            <th>Tindakan</th>
                            @if ($bisaKelola)<th class="text-end">Aksi</th>@endif
                        </tr>
                    </thead>
                    <tbody>
                        @foreach ($catatan as $k)
                            <tr>
                                <td class="text-nowrap">{{ \Carbon\Carbon::parse($k->tanggal_periksa)->format('d/m/Y') }}</td>
                                <td class="teks-panjang">{{ $k->keluhan }}</td>
                                <td><span class="pill {{ $warna[$k->tingkat_kondisi] ?? 'pill-muted' }}">{{ $k->tingkat_kondisi }}</span></td>
                                <td class="teks-panjang">{{ $k->tindakan }}</td>
                                @if ($bisaKelola)
                                    <td class="text-end text-nowrap">
                                        <button type="button" class="btn-icon" data-bs-toggle="modal" data-bs-target="#modalKondisi"
                                                data-update-url="{{ route('kondisi-medis.update', $k) }}"
                                                data-id="{{ $k->id }}"
                                                data-tanggal="{{ \Carbon\Carbon::parse($k->tanggal_periksa)->format('Y-m-d') }}"
                                                data-keluhan="{{ $k->keluhan }}"
                                                data-tingkat="{{ $k->tingkat_kondisi }}"
                                                data-tindakan="{{ $k->tindakan }}"
                                                aria-label="Ubah catatan {{ \Carbon\Carbon::parse($k->tanggal_periksa)->format('d/m/Y') }}"><i class="bi bi-pencil"></i></button>
                                        <button type="button" class="btn-icon danger" data-bs-toggle="modal" data-bs-target="#modalHapusCatatan"
                                                data-delete-url="{{ route('kondisi-medis.destroy', $k) }}"
                                                data-tanggal-teks="{{ \Carbon\Carbon::parse($k->tanggal_periksa)->format('d/m/Y') }}"
                                                aria-label="Hapus catatan {{ \Carbon\Carbon::parse($k->tanggal_periksa)->format('d/m/Y') }}"><i class="bi bi-trash"></i></button>
                                    </td>
                                @endif
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
            <div class="p-3 border-top d-flex flex-wrap align-items-center justify-content-between gap-2">
                <div class="stat-label">Menampilkan {{ $catatan->firstItem() }}–{{ $catatan->lastItem() }} dari {{ $catatan->total() }} catatan</div>
                <div>{{ $catatan->links('pagination::bootstrap-5') }}</div>
            </div>
        @endif
    </div>
</div>

@if ($bisaKelola)
{{-- MODAL TAMBAH / UBAH --}}
<div class="modal fade" id="modalKondisi" tabindex="-1" aria-labelledby="judulModalKondisi" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered modal-lg">
        <form method="POST" id="formKondisi" action="{{ $formAction }}" class="modal-content border-0" style="border-radius: 14px; overflow: hidden;">
            @csrf
            <input type="hidden" name="_method" id="inputMethod" value="{{ $modalEdit ? 'PUT' : 'POST' }}">
            <input type="hidden" name="_catatan_id" id="inputId" value="{{ $modalEdit ? $editId : 'baru' }}">

            <div class="modal-header">
                <h2 class="modal-title fs-5 fw-bold" id="judulModalKondisi"><i class="bi bi-clipboard2-pulse me-2"></i><span id="teksJudul">{{ $modalEdit ? 'Ubah Catatan Pemeriksaan' : 'Tambah Catatan Pemeriksaan' }}</span></h2>
                <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Tutup"></button>
            </div>

            <div class="modal-body">
                <div class="row g-3">
                    <div class="col-md-6">
                        <label for="tanggal_periksa" class="form-label fw-semibold">Tanggal pemeriksaan <span class="text-danger">*</span></label>
                        <input id="tanggal_periksa" name="tanggal_periksa" type="date" max="{{ $hariIni }}" value="{{ old('tanggal_periksa', $hariIni) }}" class="form-control @error('tanggal_periksa') is-invalid @enderror" required>
                        @error('tanggal_periksa') <div class="invalid-feedback">{{ $message }}</div> @enderror
                    </div>

                    <div class="col-md-6">
                        <span class="form-label fw-semibold d-block">Tingkat kondisi <span class="text-danger">*</span></span>
                        <div class="d-flex gap-2">
                            @foreach ($tingkatList as $t)
                                <div class="flex-fill">
                                    <input type="radio" class="btn-check" name="tingkat_kondisi" id="tingkat_{{ $t }}" value="{{ $t }}" @checked(old('tingkat_kondisi', 'Ringan') === $t)>
                                    <label class="btn btn-tingkat w-100" for="tingkat_{{ $t }}">{{ $t }}</label>
                                </div>
                            @endforeach
                        </div>
                        @error('tingkat_kondisi') <div class="text-danger small mt-1">{{ $message }}</div> @enderror
                    </div>

                    <div class="col-12">
                        <label for="keluhan" class="form-label fw-semibold">Keluhan <span class="text-danger">*</span></label>
                        <textarea id="keluhan" name="keluhan" rows="3" maxlength="1000" placeholder="Contoh: Demam tinggi dan batuk sejak dua hari" class="form-control @error('keluhan') is-invalid @enderror" required>{{ old('keluhan') }}</textarea>
                        @error('keluhan') <div class="invalid-feedback">{{ $message }}</div> @enderror
                    </div>

                    <div class="col-12">
                        <label for="tindakan" class="form-label fw-semibold">Tindakan <span class="text-danger">*</span></label>
                        <textarea id="tindakan" name="tindakan" rows="3" maxlength="1000" placeholder="Contoh: Diberi obat penurun panas dan dipantau tiap 4 jam" class="form-control @error('tindakan') is-invalid @enderror" required>{{ old('tindakan') }}</textarea>
                        @error('tindakan') <div class="invalid-feedback">{{ $message }}</div> @enderror
                    </div>
                </div>
            </div>

            <div class="modal-footer modal-footer-soft">
                <button type="button" class="btn btn-outline-secondary" style="border-color:#E6D8C3;color:var(--sg-accent);background:#fff;" data-bs-dismiss="modal">Batal</button>
                <button type="submit" class="btn btn-sg"><i class="bi bi-check2 me-1"></i>Simpan Catatan</button>
            </div>
        </form>
    </div>
</div>

{{-- MODAL HAPUS --}}
<div class="modal fade" id="modalHapusCatatan" tabindex="-1" aria-labelledby="judulModalHapusCatatan" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered">
        <div class="modal-content">
            <div class="modal-header">
                <h2 class="modal-title fs-5" id="judulModalHapusCatatan">Hapus Catatan Pemeriksaan</h2>
                <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Tutup"></button>
            </div>
            <div class="modal-body">
                Hapus catatan pemeriksaan tanggal <strong id="tanggalHapus"></strong>? Tindakan ini tidak dapat dibatalkan.
            </div>
            <div class="modal-footer">
                <button type="button" class="btn btn-outline-secondary" data-bs-dismiss="modal">Batal</button>
                <form method="POST" id="formHapusCatatan" action="#">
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
        const modalEl = document.getElementById('modalKondisi');
        const form = document.getElementById('formKondisi');
        const storeUrl = @json(route('kondisi-medis.store', $pengungsi));
        const hariIni = @json($hariIni);
        let bukaKarenaError = @json($bukaModal);

        function isi(d) {
            form.tanggal_periksa.value = d.tanggal || hariIni;
            form.keluhan.value = d.keluhan || '';
            form.tindakan.value = d.tindakan || '';
            const tingkat = d.tingkat || 'Ringan';
            form.querySelectorAll('input[name="tingkat_kondisi"]').forEach(r => r.checked = (r.value === tingkat));
            form.querySelectorAll('.is-invalid').forEach(el => el.classList.remove('is-invalid'));
        }

        modalEl.addEventListener('show.bs.modal', function (e) {
            if (bukaKarenaError) { bukaKarenaError = false; return; } // pertahankan isian + pesan error
            const btn = e.relatedTarget;
            const edit = btn && btn.dataset.updateUrl;
            document.getElementById('teksJudul').textContent = edit ? 'Ubah Catatan Pemeriksaan' : 'Tambah Catatan Pemeriksaan';
            document.getElementById('inputMethod').value = edit ? 'PUT' : 'POST';
            document.getElementById('inputId').value = edit ? btn.dataset.id : 'baru';
            form.action = edit ? btn.dataset.updateUrl : storeUrl;
            isi(edit ? {
                tanggal: btn.dataset.tanggal, keluhan: btn.dataset.keluhan,
                tingkat: btn.dataset.tingkat, tindakan: btn.dataset.tindakan,
            } : {});
        });

        document.getElementById('modalHapusCatatan').addEventListener('show.bs.modal', function (e) {
            document.getElementById('formHapusCatatan').action = e.relatedTarget.dataset.deleteUrl;
            document.getElementById('tanggalHapus').textContent = e.relatedTarget.dataset.tanggalTeks;
        });

        if (bukaKarenaError) {
            new bootstrap.Modal(modalEl).show();
        }
    })();
</script>
@endif
@endpush
