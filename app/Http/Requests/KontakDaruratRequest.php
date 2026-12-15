<?php

namespace App\Http\Requests;

use App\Models\Pengungsi;
use Illuminate\Foundation\Http\FormRequest;

class KontakDaruratRequest extends FormRequest
{
    public function authorize(): bool
    {
        return Pengungsi::bolehKelola($this->user());
    }

    public function rules(): array
    {
        return [
            'nama_kontak' => ['required', 'string', 'max:100'],
            'hubungan' => ['required', 'string', 'max:50'],
            'no_telepon' => ['required', 'digits_between:10,13'],
        ];
    }

    public function messages(): array
    {
        return [
            'nama_kontak.required' => 'Nama kontak wajib diisi.',
            'nama_kontak.max' => 'Nama kontak maksimal 100 karakter.',
            'hubungan.required' => 'Hubungan wajib diisi.',
            'hubungan.max' => 'Hubungan maksimal 50 karakter.',
            'no_telepon.required' => 'Nomor telepon wajib diisi.',
            'no_telepon.digits_between' => 'Nomor telepon harus 10 sampai 13 digit angka.',
        ];
    }
}
