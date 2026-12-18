<?php

namespace App\Http\Requests;

use App\Models\KondisiMedis;
use App\Models\Pengungsi;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class KondisiMedisRequest extends FormRequest
{
    public function authorize(): bool
    {
        // Admin BPBD hanya boleh melihat; hanya Relawan Posko yang boleh mengelola.
        return Pengungsi::bolehKelola($this->user());
    }

    public function rules(): array
    {
        return [
            'tanggal_periksa' => ['required', 'date_format:Y-m-d', 'before_or_equal:today'],
            'keluhan' => ['required', 'string', 'max:1000'],
            'tingkat_kondisi' => ['required', Rule::in(KondisiMedis::TINGKAT)],
            'tindakan' => ['required', 'string', 'max:1000'],
        ];
    }

    public function messages(): array
    {
        return [
            'tanggal_periksa.required' => 'Tanggal pemeriksaan wajib diisi.',
            'tanggal_periksa.date_format' => 'Format tanggal pemeriksaan tidak valid.',
            'tanggal_periksa.before_or_equal' => 'Tanggal pemeriksaan tidak boleh lebih dari hari ini.',
            'keluhan.required' => 'Keluhan wajib diisi.',
            'keluhan.max' => 'Keluhan maksimal 1000 karakter.',
            'tingkat_kondisi.required' => 'Tingkat kondisi wajib dipilih.',
            'tingkat_kondisi.in' => 'Tingkat kondisi harus Ringan, Sedang, atau Berat.',
            'tindakan.required' => 'Tindakan wajib diisi.',
            'tindakan.max' => 'Tindakan maksimal 1000 karakter.',
        ];
    }
}
