<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

class UbahJumlahPenerimaanRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()?->role === 'Relawan Posko'
            && $this->user()?->posko_id !== null;
    }

    public function rules(): array
    {
        return [
            'jumlah' => ['required', 'integer', 'min:1', 'max:4294967295'],
        ];
    }

    public function messages(): array
    {
        return [
            'jumlah.required' => 'Jumlah penerimaan wajib diisi.',
            'jumlah.integer' => 'Jumlah penerimaan harus berupa bilangan bulat.',
            'jumlah.min' => 'Jumlah penerimaan minimal 1.',
            'jumlah.max' => 'Jumlah penerimaan terlalu besar.',
        ];
    }
}
