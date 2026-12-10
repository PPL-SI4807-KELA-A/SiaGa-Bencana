<form method="POST" action="{{ $formAction }}">
    @csrf
    @if ($formMethod !== 'POST')
        @method($formMethod)
    @endif

    <div class="mb-3">
        <label for="nama_instansi" class="form-label">Nama Instansi <span class="text-danger">*</span></label>
        <input id="nama_instansi" name="nama_instansi" type="text" maxlength="150"
               value="{{ old('nama_instansi', $kontak?->nama_instansi) }}"
               class="form-control @error('nama_instansi') is-invalid @enderror" required>
        @error('nama_instansi') <div class="invalid-feedback">{{ $message }}</div> @enderror
    </div>

    <div class="row g-3 mb-3">
        <div class="col-md-6">
            <label for="jenis_layanan" class="form-label">Jenis Layanan <span class="text-danger">*</span></label>
            <select id="jenis_layanan" name="jenis_layanan" class="form-select @error('jenis_layanan') is-invalid @enderror" required>
                <option value="">Pilih jenis layanan</option>
                @foreach ($jenisList as $jenis)
                    <option value="{{ $jenis }}" @selected(old('jenis_layanan', $kontak?->jenis_layanan) === $jenis)>{{ $jenis }}</option>
                @endforeach
            </select>
            @error('jenis_layanan') <div class="invalid-feedback">{{ $message }}</div> @enderror
        </div>

        <div class="col-md-6">
            <label for="nomor_telepon" class="form-label">Nomor Telepon <span class="text-danger">*</span></label>
            <input id="nomor_telepon" name="nomor_telepon" type="text" maxlength="20"
                   value="{{ old('nomor_telepon', $kontak?->nomor_telepon) }}"
                   class="form-control @error('nomor_telepon') is-invalid @enderror" required>
            @error('nomor_telepon') <div class="invalid-feedback">{{ $message }}</div> @enderror
        </div>
    </div>

    <div class="mb-3">
        <label for="desa_kelurahan" class="form-label">Desa/Kelurahan</label>
        <input id="desa_kelurahan" name="desa_kelurahan" type="text" maxlength="100"
               value="{{ old('desa_kelurahan', $kontak?->desa_kelurahan) }}"
               class="form-control @error('desa_kelurahan') is-invalid @enderror">
        <div class="form-text">Boleh dikosongkan bila layanan mencakup seluruh wilayah.</div>
        @error('desa_kelurahan') <div class="invalid-feedback">{{ $message }}</div> @enderror
    </div>

    @isset($kontak)
        <div class="mb-4">
            <label for="aktif" class="form-label">Status <span class="text-danger">*</span></label>
            <select id="aktif" name="aktif" class="form-select @error('aktif') is-invalid @enderror" required>
                <option value="1" @selected((string) old('aktif', (int) $kontak->aktif) === '1')>Aktif</option>
                <option value="0" @selected((string) old('aktif', (int) $kontak->aktif) === '0')>Nonaktif</option>
            </select>
            @error('aktif') <div class="invalid-feedback">{{ $message }}</div> @enderror
        </div>
    @endisset

    <div class="d-flex gap-2 mt-4">
        <button type="submit" class="btn btn-sg">{{ $submitLabel }}</button>
        <a href="{{ route('kontak-layanan.index') }}" class="btn btn-outline-secondary">Batal</a>
    </div>
</form>