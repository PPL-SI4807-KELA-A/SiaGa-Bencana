@csrf

<div class="mb-3">
    <label for="permintaan_id" class="form-label">Permintaan <span class="text-danger">*</span></label>
    @if ($tindakLanjut)
        <input type="hidden" name="permintaan_id" value="{{ $tindakLanjut->permintaan_id }}">
        <input id="permintaan_id" type="text" class="form-control" value="{{ $permintaanTerkait->kode_pelacakan }} — {{ $permintaanTerkait->jenis_kebutuhan }} ({{ $permintaanTerkait->lokasi }})" readonly>
    @else
    <select id="permintaan_id" name="permintaan_id" class="form-select @error('permintaan_id') is-invalid @enderror" required>
        <option value="">Pilih permintaan</option>
        @foreach ($daftarPermintaan as $permintaan)
            <option value="{{ $permintaan->id }}" @selected((string) old('permintaan_id', $tindakLanjut?->permintaan_id) === (string) $permintaan->id)>
                {{ $permintaan->kode_pelacakan }} — {{ $permintaan->jenis_kebutuhan }} ({{ $permintaan->lokasi }})
            </option>
        @endforeach
    </select>
    @endif
    @error('permintaan_id')<div class="invalid-feedback">{{ $message }}</div>@enderror
</div>

<div class="mb-3">
    <label for="prioritas" class="form-label">Prioritas <span class="text-danger">*</span></label>
    <select id="prioritas" name="prioritas" class="form-select @error('prioritas') is-invalid @enderror" required>
        <option value="">Pilih prioritas</option>
        @foreach (\App\Models\TindakLanjutPermintaan::PRIORITAS as $prioritas)
            <option value="{{ $prioritas }}" @selected(old('prioritas', $tindakLanjut?->prioritas) === $prioritas)>{{ $prioritas }}</option>
        @endforeach
    </select>
    @error('prioritas')<div class="invalid-feedback">{{ $message }}</div>@enderror
</div>

<div class="mb-3">
    <label for="status" class="form-label">Status <span class="text-danger">*</span></label>
    <select id="status" name="status" class="form-select @error('status') is-invalid @enderror" required>
        <option value="">Pilih status</option>
        @foreach (\App\Models\TindakLanjutPermintaan::STATUS as $status)
            <option value="{{ $status }}" @selected(old('status', $tindakLanjut?->status) === $status)>{{ $status }}</option>
        @endforeach
    </select>
    @error('status')<div class="invalid-feedback">{{ $message }}</div>@enderror
</div>

<div class="mb-3">
    <label for="alasan" class="form-label">Alasan penolakan</label>
    <textarea id="alasan" name="alasan" rows="3" class="form-control @error('alasan') is-invalid @enderror">{{ old('alasan', $tindakLanjut?->alasan) }}</textarea>
    <div class="form-text">Wajib diisi jika status yang dipilih adalah Ditolak.</div>
    @error('alasan')<div class="invalid-feedback">{{ $message }}</div>@enderror
</div>
