<?php

namespace App\Services;

use App\Models\StokPosko;
use App\Models\PenerimaanLogistik;
use App\Models\DistribusiBantuan;
use Illuminate\Database\UniqueConstraintViolationException;
use Illuminate\Support\Arr;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class StokService
{
    private const MAKSIMUM_STOK = 4294967295;

    public function tambahBarang(array $data): StokPosko
    {
        $payload = Arr::only($data, [
            'posko_id', 'nama_posko', 'barang_id', 'kode_barang', 'nama_barang',
            'kategori', 'satuan', 'jumlah_stok', 'batas_minimum',
        ]);

        if (($payload['jumlah_stok'] ?? 0) < 0 || ($payload['batas_minimum'] ?? 0) < 0) {
            throw ValidationException::withMessages([
                'jumlah_stok' => 'Jumlah stok dan batas minimum tidak boleh negatif.',
            ]);
        }

        try {
            return StokPosko::create($payload + ['memiliki_transaksi' => false]);
        } catch (UniqueConstraintViolationException) {
            $field = array_key_exists('barang_id', $payload) ? 'barang_id' : 'kode_barang';

            throw ValidationException::withMessages([
                $field => 'Barang ini sudah ada di daftar stok posko Anda.',
            ]);
        }
    }

    public function ubahBatasMinimum(StokPosko $stok, int $batasMinimum): StokPosko
    {
        if ($batasMinimum < 0) {
            throw ValidationException::withMessages([
                'batas_minimum' => 'Batas minimum tidak boleh negatif.',
            ]);
        }

        $stok->update(['batas_minimum' => $batasMinimum]);

        return $stok;
    }

    public function terimaLogistik(StokPosko $stok, array $data): PenerimaanLogistik
    {
        $jumlah = (int) ($data['jumlah'] ?? 0);
        $poskoId = (int) ($data['posko_id'] ?? 0);

        if ($jumlah < 1) {
            throw ValidationException::withMessages([
                'jumlah' => 'Jumlah penerimaan minimal 1.',
            ]);
        }

        return DB::transaction(function () use ($stok, $data, $jumlah, $poskoId): PenerimaanLogistik {
            $stokTerkini = StokPosko::query()
                ->lockForUpdate()
                ->findOrFail($stok->getKey());

            if ($stokTerkini->posko_id !== $poskoId) {
                throw ValidationException::withMessages([
                    'stok_posko_id' => 'Barang stok tidak tersedia di posko Anda.',
                ]);
            }

            if ($stokTerkini->jumlah_stok > self::MAKSIMUM_STOK - $jumlah) {
                throw ValidationException::withMessages([
                    'jumlah' => 'Jumlah penerimaan melebihi kapasitas stok yang dapat disimpan.',
                ]);
            }

            $stokTerkini->jumlah_stok += $jumlah;
            $stokTerkini->memiliki_transaksi = true;
            $stokTerkini->save();

            return PenerimaanLogistik::create([
                'posko_id' => $poskoId,
                'stok_posko_id' => $stokTerkini->getKey(),
                'sumber_bantuan_id' => (int) $data['sumber_bantuan_id'],
                'jumlah' => $jumlah,
            ]);
        });
    }

    public function distribusikan(StokPosko $stok, array $data): DistribusiBantuan
    {
        $jumlah = (int) ($data['jumlah'] ?? 0);
        $poskoId = (int) ($data['posko_id'] ?? 0);

        if ($jumlah < 1 || $jumlah > self::MAKSIMUM_STOK) {
            throw ValidationException::withMessages([
                'jumlah' => 'Jumlah distribusi harus di antara 1 dan batas maksimum stok.',
            ]);
        }

        return DB::transaction(function () use ($stok, $data, $jumlah, $poskoId): DistribusiBantuan {
            $stokTerkini = StokPosko::query()
                ->where('posko_id', $poskoId)
                ->lockForUpdate()
                ->findOrFail($stok->getKey());

            if ($stokTerkini->jumlah_stok < $jumlah) {
                throw ValidationException::withMessages([
                    'jumlah' => 'Jumlah distribusi melebihi stok yang tersedia.',
                ]);
            }

            $stokTerkini->jumlah_stok -= $jumlah;
            $stokTerkini->memiliki_transaksi = true;
            $stokTerkini->save();

            return DistribusiBantuan::create([
                'posko_id' => $poskoId,
                'tanggal_distribusi' => $data['tanggal_distribusi'],
                'penerima' => $data['penerima'],
                'stok_posko_id' => $stokTerkini->getKey(),
                'permintaan_mendesak_id' => $data['permintaan_mendesak_id'] ?? null,
                'jumlah' => $jumlah,
            ]);
        });
    }

    public function ubahJumlahPenerimaan(PenerimaanLogistik $penerimaan, int $jumlah, int $poskoId): PenerimaanLogistik
    {
        if ($jumlah < 1 || $jumlah > self::MAKSIMUM_STOK) {
            throw ValidationException::withMessages([
                'jumlah' => 'Jumlah penerimaan harus di antara 1 dan batas maksimum stok.',
            ]);
        }

        return DB::transaction(function () use ($penerimaan, $jumlah, $poskoId): PenerimaanLogistik {
            $penerimaanTerkini = PenerimaanLogistik::query()
                ->where('posko_id', $poskoId)
                ->lockForUpdate()
                ->findOrFail($penerimaan->getKey());

            $stokTerkini = StokPosko::query()
                ->where('posko_id', $poskoId)
                ->lockForUpdate()
                ->findOrFail($penerimaanTerkini->stok_posko_id);

            $selisih = $jumlah - $penerimaanTerkini->jumlah;

            if ($selisih < 0 && $stokTerkini->jumlah_stok < abs($selisih)) {
                throw ValidationException::withMessages([
                    'jumlah' => 'Jumlah tidak dapat dikurangi karena sebagian stok sudah digunakan.',
                ]);
            }

            if ($selisih > 0 && $stokTerkini->jumlah_stok > self::MAKSIMUM_STOK - $selisih) {
                throw ValidationException::withMessages([
                    'jumlah' => 'Jumlah perubahan melebihi kapasitas stok yang dapat disimpan.',
                ]);
            }

            $stokTerkini->jumlah_stok += $selisih;
            $stokTerkini->save();

            $penerimaanTerkini->jumlah = $jumlah;
            $penerimaanTerkini->save();

            return $penerimaanTerkini;
        });
    }

    /** Hapus barang dari daftar stok, hanya jika belum ada transaksi. */
    public function hapusBarang(StokPosko $stok): void
    {
        DB::transaction(function () use ($stok) {
            $terkini = StokPosko::whereKey($stok->id)->lockForUpdate()->first();

            if (! $terkini) {
                return;
            }

            if ($terkini->memiliki_transaksi) {
                throw ValidationException::withMessages([
                    'hapus' => 'Barang tidak dapat dihapus karena sudah memiliki transaksi.',
                ]);
            }

            $terkini->delete();
        });
    }
}
