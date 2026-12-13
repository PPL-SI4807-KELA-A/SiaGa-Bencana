<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

class VerifikasiLaporanRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true; // dibatasi middleware peran:Admin BPBD pada route
    }

    // Prioritas hanya untuk laporan terverifikasi, alasan hanya untuk laporan ditolak.
    protected function prepareForValidation(): void
    {
        $hasil = $this->input('hasil');

        if ($hasil !== 'Terverifikasi') {
            $this->merge(['prioritas' => null]);
        }
        if ($hasil !== 'Ditolak') {
            $this->merge(['alasan' => null]);
        }
    }

    public function rules(): array
    {
        return [
            'hasil' => ['required', 'in:Terverifikasi,Ditolak'],
            'prioritas' => ['nullable', 'in:Tinggi,Sedang,Rendah'],
            'alasan' => ['required_if:hasil,Ditolak', 'nullable', 'string', 'max:500'],
            'catatan_internal' => ['nullable', 'string', 'max:1000'],
        ];
    }

    public function messages(): array
    {
        return [
            'hasil.required' => 'Hasil verifikasi wajib dipilih.',
            'hasil.in' => 'Hasil verifikasi harus Terverifikasi atau Ditolak.',
            'prioritas.in' => 'Prioritas harus Tinggi, Sedang, atau Rendah.',
            'alasan.required_if' => 'Alasan penolakan wajib diisi jika laporan ditolak.',
        ];
    }
}