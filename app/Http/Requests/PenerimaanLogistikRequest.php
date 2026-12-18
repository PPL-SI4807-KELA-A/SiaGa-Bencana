<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class PenerimaanLogistikRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()?->role === 'Relawan Posko'
            && $this->user()?->posko_id !== null;
    }

    public function rules(): array
    {
        $poskoId = (int) $this->user()->posko_id;

        return [
            'sumber_bantuan_id' => [
                'required',
                'integer',
                Rule::exists('sumber_bantuan', 'id')->where('aktif', true),
            ],
            'stok_posko_id' => [
                'required',
                'integer',
                Rule::exists('stok_poskos', 'id')->where('posko_id', $poskoId),
            ],
            'jumlah' => ['required', 'integer', 'min:1', 'max:4294967295'],
        ];
    }

    public function messages(): array
    {
        return [
            'sumber_bantuan_id.required' => 'Sumber bantuan wajib dipilih.',
            'sumber_bantuan_id.exists' => 'Sumber bantuan tidak ditemukan atau sudah tidak aktif.',
            'stok_posko_id.required' => 'Barang stok wajib dipilih.',
            'stok_posko_id.exists' => 'Barang stok tidak tersedia di posko Anda.',
            'jumlah.required' => 'Jumlah penerimaan wajib diisi.',
            'jumlah.integer' => 'Jumlah penerimaan harus berupa bilangan bulat.',
            'jumlah.min' => 'Jumlah penerimaan minimal 1.',
            'jumlah.max' => 'Jumlah penerimaan terlalu besar.',
        ];
    }
}
