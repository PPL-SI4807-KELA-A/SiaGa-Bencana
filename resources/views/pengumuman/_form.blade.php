<form method="POST" action="{{ $formAction }}">
    @csrf
    @if ($formMethod !== 'POST')
        @method($formMethod)
    @endif

    <div class="mb-3">
        <label for="judul" class="form-label">Judul <span class="text-danger">*</span></label>
        <input id="judul" name="judul" type="text" maxlength="150"
               value="{{ old('judul', $pengumuman?->judul) }}"
               class="form-control @error('judul') is-invalid @enderror" required>
        @error('judul') <div class="invalid-feedback">{{ $message }}</div> @enderror
    </div>

    <div class="row g-3 mb-3">
        <div class="col-md-4">
            <label for="kategori" class="form-label">Kategori <span class="text-danger">*</span></label>
            <select id="kategori" name="kategori" class="form-select @error('kategori') is-invalid @enderror" required>
                <option value="">Pilih kategori</option>
                @foreach ($kategoriList as $kategori)
                    <option value="{{ $kategori }}" @selected(old('kategori', $pengumuman?->kategori) === $kategori)>{{ $kategori }}</option>
                @endforeach
            </select>
            @error('kategori') <div class="invalid-feedback">{{ $message }}</div> @enderror
        </div>

        <div class="col-md-4">
            <label for="tanggal_tayang" class="form-label">Tanggal Tayang <span class="text-danger">*</span></label>
            <input id="tanggal_tayang" name="tanggal_tayang" type="date"
                   value="{{ old('tanggal_tayang', $pengumuman?->tanggal_tayang?->format('Y-m-d') ?? now()->format('Y-m-d')) }}"
                   class="form-control @error('tanggal_tayang') is-invalid @enderror" required>
            @error('tanggal_tayang') <div class="invalid-feedback">{{ $message }}</div> @enderror
        </div>

        <div class="col-md-4">
            <label for="status" class="form-label">Status <span class="text-danger">*</span></label>
            <select id="status" name="status" class="form-select @error('status') is-invalid @enderror" required>
                <option value="">Pilih status</option>
                @foreach ($statusList as $status)
                    <option value="{{ $status }}" @selected(old('status', $pengumuman?->status ?? 'Draf') === $status)>{{ $status }}</option>
                @endforeach
            </select>
            @error('status') <div class="invalid-feedback">{{ $message }}</div> @enderror
        </div>
    </div>

    <div class="mb-4">
        <label for="isi" class="form-label">Isi Pengumuman <span class="text-danger">*</span></label>
        <textarea id="isi" name="isi" rows="7" maxlength="5000"
                  class="form-control @error('isi') is-invalid @enderror" required>{{ old('isi', $pengumuman?->isi) }}</textarea>
        @error('isi') <div class="invalid-feedback">{{ $message }}</div> @enderror
    </div>

    <div class="d-flex gap-2">
        <button type="submit" class="btn btn-sg">{{ $submitLabel }}</button>
        <a href="{{ route('pengumuman.index') }}" class="btn btn-outline-secondary">Batal</a>
    </div>
</form>