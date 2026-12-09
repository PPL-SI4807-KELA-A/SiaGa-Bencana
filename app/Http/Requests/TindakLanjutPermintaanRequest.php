<?php

namespace App\Http\Requests;

use App\Models\TindakLanjutPermintaan;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class TindakLanjutPermintaanRequest extends FormRequest
{
    protected function prepareForValidation(): void
    {
        $tindakLanjut = $this->route('tindakLanjut');

        if ($tindakLanjut instanceof TindakLanjutPermintaan) {
            $this->merge([
                'permintaan_id' => $tindakLanjut->permintaan_id,
            ]);
        }
    }

    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            'permintaan_id' => ['required', 'integer', Rule::exists('permintaan_mendesak', 'id')],
            'prioritas' => ['required', 'string', Rule::in(TindakLanjutPermintaan::PRIORITAS)],
            'status' => ['required', 'string', Rule::in(TindakLanjutPermintaan::STATUS)],
            'alasan' => ['nullable', 'string', 'required_if:status,Ditolak'],
        ];
    }

    public function messages(): array
    {
        return [
            'permintaan_id.required' => 'Permintaan wajib dipilih.',
            'permintaan_id.integer' => 'Permintaan yang dipilih tidak valid.',
            'permintaan_id.exists' => 'Permintaan yang dipilih tidak ditemukan.',
            'prioritas.required' => 'Prioritas wajib dipilih.',
            'prioritas.in' => 'Prioritas yang dipilih tidak valid.',
            'status.required' => 'Status wajib dipilih.',
            'status.in' => 'Status yang dipilih tidak valid.',
            'alasan.required_if' => 'Alasan wajib diisi jika status Ditolak.',
            'alasan.string' => 'Alasan harus berupa teks.',
        ];
    }
}
