<?php

namespace App\Http\Requests;

use App\Models\KontakLayanan;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class KontakLayananRequest extends FormRequest
{
    public function authorize(): bool
    {
        // Pembatasan peran dilakukan oleh middleware pada route.
        return true;
    }

    public function rules(): array
    {
        $isUpdate = $this->isMethod('PUT') || $this->isMethod('PATCH');

        return [
            'nama_instansi' => ['required', 'string', 'max:150'],
            'jenis_layanan' => ['required', 'string', Rule::in(KontakLayanan::JENIS_LAYANAN)],
            'nomor_telepon' => ['required', 'string', 'max:20', 'regex:/^\+?[0-9][0-9\s\-]{2,18}$/'],
            'desa_kelurahan' => ['nullable', 'string', 'max:100'],
            'aktif' => $isUpdate ? ['required', 'boolean'] : ['prohibited'],
        ];
    }

    public function messages(): array
    {
        return [
            'nama_instansi.required' => 'Nama instansi wajib diisi.',
            'nama_instansi.max' => 'Nama instansi maksimal 150 karakter.',
            'jenis_layanan.required' => 'Jenis layanan wajib dipilih.',
            'jenis_layanan.in' => 'Jenis layanan tidak valid.',
            'nomor_telepon.required' => 'Nomor telepon wajib diisi.',
            'nomor_telepon.regex' => 'Nomor telepon hanya boleh berisi angka, spasi, tanda hubung, dan tanda + di awal.',
            'nomor_telepon.max' => 'Nomor telepon maksimal 20 karakter.',
            'desa_kelurahan.max' => 'Desa/kelurahan maksimal 100 karakter.',
            'aktif.required' => 'Status wajib dipilih.',
            'aktif.boolean' => 'Status tidak valid.',
        ];
    }
}