<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Support\Facades\Schema;
use Illuminate\Validation\Rule;

class DistribusiBantuanRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()?->role === 'Relawan Posko'
            && $this->user()?->posko_id !== null;
    }

    public function rules(): array
    {
        $poskoId = (int) $this->user()->posko_id;
        $permintaanRules = ['nullable', 'integer'];

        if (Schema::hasTable('permintaan_mendesak')) {
            $permintaanRules[] = Rule::exists('permintaan_mendesak', 'id');
        } else {
            $permintaanRules[] = 'prohibited';
        }

        return [
            'tanggal_distribusi' => ['required', 'date'],
            'penerima' => ['required', 'string', 'max:255'],
            'stok_posko_id' => [
                'required',
                'integer',
                Rule::exists('stok_poskos', 'id')->where('posko_id', $poskoId),
            ],
            'permintaan_mendesak_id' => $permintaanRules,
            'jumlah' => ['required', 'integer', 'min:1', 'max:4294967295'],
        ];
    }

    public function messages(): array
    {
        return [
            'tanggal_distribusi.required' => 'Tanggal distribusi wajib diisi.',
            'tanggal_distribusi.date' => 'Tanggal distribusi tidak valid.',
            'penerima.required' => 'Nama penerima atau posko tujuan wajib diisi.',
            'penerima.max' => 'Nama penerima atau posko tujuan maksimal 255 karakter.',
            'stok_posko_id.required' => 'Barang dari stok posko wajib dipilih.',
            'stok_posko_id.exists' => 'Barang tersebut tidak tersedia di stok posko Anda.',
            'permintaan_mendesak_id.exists' => 'Permintaan terkait tidak ditemukan.',
            'permintaan_mendesak_id.prohibited' => 'Pilihan permintaan belum tersedia.',
            'jumlah.required' => 'Jumlah distribusi wajib diisi.',
            'jumlah.integer' => 'Jumlah distribusi harus berupa bilangan bulat.',
            'jumlah.min' => 'Jumlah distribusi minimal 1.',
            'jumlah.max' => 'Jumlah distribusi terlalu besar.',
        ];
    }
}
