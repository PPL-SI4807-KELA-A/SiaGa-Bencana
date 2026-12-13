<?php

namespace Tests\Feature;

use App\Http\Requests\VerifikasiLaporanRequest;
use Illuminate\Support\Facades\Validator;
use Tests\TestCase;

class VerifikasiLaporanRequestTest extends TestCase
{
    private function galat(array $data)
    {
        $validator = Validator::make($data, (new VerifikasiLaporanRequest())->rules());
        $validator->fails();

        return $validator->errors();
    }

    public function test_hasil_wajib_dan_hanya_terverifikasi_atau_ditolak(): void
    {
        $this->assertTrue($this->galat([])->has('hasil'));
        $this->assertTrue($this->galat(['hasil' => 'Mungkin'])->has('hasil'));
        $this->assertFalse($this->galat(['hasil' => 'Terverifikasi'])->has('hasil'));
    }

    public function test_penolakan_wajib_disertai_alasan(): void
    {
        $this->assertTrue($this->galat(['hasil' => 'Ditolak'])->has('alasan'));
        $this->assertFalse($this->galat(['hasil' => 'Ditolak', 'alasan' => 'Laporan ganda'])->has('alasan'));
        $this->assertFalse($this->galat(['hasil' => 'Terverifikasi'])->has('alasan'));
    }

    public function test_prioritas_hanya_tinggi_sedang_atau_rendah(): void
    {
        $this->assertTrue($this->galat(['hasil' => 'Terverifikasi', 'prioritas' => 'Kritis'])->has('prioritas'));

        foreach (['Tinggi', 'Sedang', 'Rendah'] as $prioritas) {
            $this->assertFalse($this->galat(['hasil' => 'Terverifikasi', 'prioritas' => $prioritas])->has('prioritas'));
        }
    }
}