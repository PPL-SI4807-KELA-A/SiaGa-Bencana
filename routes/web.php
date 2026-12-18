<?php

use Illuminate\Support\Facades\Route;
use App\Http\Controllers\Auth\LoginController;
use App\Http\Controllers\BarangController;
use App\Http\Controllers\PermintaanMendesakController;
use App\Http\Controllers\PoskoController;
use App\Http\Controllers\WilayahTerdampakController;
use App\Http\Controllers\SumberBantuanController;
use App\Http\Controllers\KategoriBencanaController;
use App\Http\Controllers\LaporanKejadianController;
use App\Http\Controllers\LaporanKejadianPublikController;
use App\Http\Controllers\PengungsiController;
use App\Http\Controllers\StokPoskoController;
use App\Http\Controllers\FasilitasPoskoController;
use App\Http\Controllers\PenerimaanLogistikController;
use App\Http\Controllers\DistribusiBantuanController;
use App\Http\Controllers\DashboardController;
use App\Models\PermintaanMendesak;
use App\Http\Controllers\PengumumanController;
use App\Http\Controllers\PengumumanPublikController;
use App\Http\Controllers\TindakLanjutPermintaanController;
use App\Http\Controllers\KondisiMedisController;
use App\Http\Controllers\KontakLayananController;
use App\Http\Controllers\KontakLayananPublikController;
use App\Http\Controllers\VerifikasiLaporanController;

Route::redirect('/', '/posko');

// CHORE Login
Route::middleware('guest')->group(function () {
    Route::get('/login', [LoginController::class, 'create'])->name('login');
    Route::post('/login', [LoginController::class, 'store'])
        ->middleware('throttle:5,1')
        ->name('login.proses');
});

Route::post('/logout', [LoginController::class, 'destroy'])
    ->middleware('auth')
    ->name('logout');
Route::get('/dasbor', DashboardController::class)
    ->middleware(['auth', 'peran:Admin BPBD,Relawan Posko'])
    ->name('dasbor');

// DAHIF-1
Route::middleware(['auth', 'peran:Admin BPBD'])->group(function () {
    Route::resource('admin/wilayah-terdampak', WilayahTerdampakController::class)
        ->only(['index', 'create', 'store', 'show', 'edit', 'update', 'destroy'])
        ->names('wilayah-terdampak');
});

// DAHIF-6
Route::middleware(['auth', 'peran:Admin BPBD'])->group(function () {
    Route::resource('admin/barang', BarangController::class)
        ->only(['index', 'create', 'store', 'edit', 'update', 'destroy'])
        ->names('barang');
});

// DAHIF-7: semua route detail menggunakan kode pelacakan sebagai route key.
Route::bind('kode_pelacakan', function (string $value) {
    return PermintaanMendesak::query()
        ->where('kode_pelacakan', $value)
        ->firstOrFail();
});

Route::get('/permintaan-mendesak/create', [PermintaanMendesakController::class, 'create'])
    ->name('permintaan-mendesak.create');
Route::post('/permintaan-mendesak', [PermintaanMendesakController::class, 'store'])
    ->name('permintaan-mendesak.store');
Route::get('/permintaan-mendesak/lacak', [PermintaanMendesakController::class, 'lacak'])
    ->name('permintaan-mendesak.lacak');
Route::post('/permintaan-mendesak/lacak', [PermintaanMendesakController::class, 'prosesLacak'])
    ->name('permintaan-mendesak.proses-lacak');
Route::get('/permintaan-mendesak/{kode_pelacakan}/edit', [PermintaanMendesakController::class, 'edit'])
    ->name('permintaan-mendesak.edit');
Route::put('/permintaan-mendesak/{kode_pelacakan}', [PermintaanMendesakController::class, 'update'])
    ->name('permintaan-mendesak.update');
Route::patch('/permintaan-mendesak/{kode_pelacakan}', [PermintaanMendesakController::class, 'update']);
Route::delete('/permintaan-mendesak/{kode_pelacakan}', [PermintaanMendesakController::class, 'destroy'])
    ->name('permintaan-mendesak.destroy');
Route::get('/permintaan-mendesak/{kode_pelacakan}', [PermintaanMendesakController::class, 'show'])
    ->name('permintaan-mendesak.show');

Route::middleware(['auth', 'peran:Admin BPBD,Relawan Posko'])->group(function () {
    Route::get('/admin/permintaan-mendesak', [PermintaanMendesakController::class, 'index'])
        ->name('admin.permintaan-mendesak.index');
});

// DAHIF-17
Route::middleware(['auth', 'peran:Admin BPBD,Relawan Posko'])->group(function () {
    Route::get('/tindak-lanjut-permintaan', [TindakLanjutPermintaanController::class, 'index'])
        ->name('tindak-lanjut-permintaan.index');
    Route::get('/tindak-lanjut-permintaan/create', [TindakLanjutPermintaanController::class, 'create'])
        ->name('tindak-lanjut-permintaan.create');
    Route::post('/tindak-lanjut-permintaan', [TindakLanjutPermintaanController::class, 'store'])
        ->name('tindak-lanjut-permintaan.store');
    Route::get('/tindak-lanjut-permintaan/{tindakLanjut}/edit', [TindakLanjutPermintaanController::class, 'edit'])
        ->name('tindak-lanjut-permintaan.edit');
    Route::put('/tindak-lanjut-permintaan/{tindakLanjut}', [TindakLanjutPermintaanController::class, 'update'])
        ->name('tindak-lanjut-permintaan.update');
    Route::delete('/tindak-lanjut-permintaan/{tindakLanjut}', [TindakLanjutPermintaanController::class, 'destroy'])
        ->name('tindak-lanjut-permintaan.destroy');
});

// DAHIF-2
Route::middleware(['auth', 'peran:Admin BPBD'])->group(function () {
    Route::patch('admin/posko/{posko}/status-operasional', [PoskoController::class, 'toggleStatusOperasional'])
        ->name('posko.status-operasional');
    Route::patch('admin/posko/{posko}/aktif', [PoskoController::class, 'toggleAktif'])
        ->name('posko.aktif');
    Route::resource('admin/posko', PoskoController::class)
        ->except(['destroy'])
        ->names('posko');
});
Route::get('posko', [\App\Http\Controllers\PoskoPublikController::class, 'index'])
    ->name('posko.publik');

// DAHIF-4
Route::middleware(['auth', 'peran:Admin BPBD,Relawan Posko'])->group(function () {
    Route::resource('sumber-bantuan', SumberBantuanController::class)
        ->only(['index', 'create', 'store', 'edit', 'update', 'destroy'])
        ->names('sumber-bantuan');
});

// DAHIF-8
Route::middleware(['auth', 'peran:Admin BPBD'])->group(function () {
    Route::resource('kategori-bencana', KategoriBencanaController::class)
        ->except('show')
        ->parameters(['kategori-bencana' => 'kategori_bencana']);
});

// DAHIF-9
Route::prefix('lapor-kejadian')
    ->name('laporan-kejadian.publik.')
    ->middleware('throttle:20,1,laporan')
    ->group(function () {
    Route::get('/', [LaporanKejadianPublikController::class, 'create'])->name('create');
    Route::post('/', [LaporanKejadianPublikController::class, 'store'])->name('store');
    Route::get('/cek', [LaporanKejadianPublikController::class, 'cek'])->name('cek');
    Route::get('/{kode}', [LaporanKejadianPublikController::class, 'show'])->name('show');
    Route::get('/{kode}/ubah', [LaporanKejadianPublikController::class, 'edit'])->name('edit');
    Route::put('/{kode}', [LaporanKejadianPublikController::class, 'update'])->name('update');
    Route::delete('/{kode}', [LaporanKejadianPublikController::class, 'destroy'])->name('destroy');
});
Route::middleware(['auth', 'peran:Admin BPBD'])->group(function () {
    Route::get('laporan-kejadian', [LaporanKejadianController::class, 'index'])->name('laporan-kejadian.index');
    Route::get('laporan-kejadian/{laporan}', [LaporanKejadianController::class, 'show'])->name('laporan-kejadian.show');
});

// DAHIF-10
Route::middleware(['auth', 'peran:Admin BPBD,Relawan Posko'])->group(function () {
    Route::get('relawan/fasilitas-posko', [FasilitasPoskoController::class, 'index'])
        ->name('fasilitas-posko.index');
});
Route::middleware(['auth', 'peran:Relawan Posko'])->group(function () {
    Route::resource('relawan/fasilitas-posko', FasilitasPoskoController::class)
        ->except(['show', 'index'])
        ->names('fasilitas-posko');
});

// DAHIF-3
Route::middleware('auth')->group(function () {
    Route::get('relawan/pengungsi', [PengungsiController::class, 'index'])
        ->middleware('peran:Admin BPBD,Relawan Posko')
        ->name('pengungsi.index');

    Route::middleware('peran:Relawan Posko')->group(function () {
        Route::post('relawan/pengungsi', [PengungsiController::class, 'store'])->name('pengungsi.store');
        Route::put('relawan/pengungsi/{pengungsi}', [PengungsiController::class, 'update'])->name('pengungsi.update');
        Route::delete('relawan/pengungsi/{pengungsi}', [PengungsiController::class, 'destroy'])->name('pengungsi.destroy');
    });
});

// DAHIF-5
Route::middleware(['auth', 'peran:Admin BPBD,Relawan Posko'])->group(function () {
    Route::prefix('stok-logistik')->name('stok-posko.')->group(function () {
        Route::get('/', [StokPoskoController::class, 'index'])->name('index');
        Route::post('/', [StokPoskoController::class, 'store'])->name('store');
        Route::patch('/{stokPosko}', [StokPoskoController::class, 'update'])->name('update');
        Route::delete('/{stokPosko}', [StokPoskoController::class, 'destroy'])->name('destroy');
    });
});

// DAHIF-15
Route::middleware(['auth', 'peran:Relawan Posko'])->group(function () {
    Route::get('relawan/penerimaan-logistik', [PenerimaanLogistikController::class, 'index'])
        ->name('penerimaan-logistik.index');
    Route::post('relawan/penerimaan-logistik', [PenerimaanLogistikController::class, 'store'])
        ->name('penerimaan-logistik.store');
    Route::get('relawan/penerimaan-logistik/{penerimaanLogistik}/edit', [PenerimaanLogistikController::class, 'edit'])
        ->name('penerimaan-logistik.edit');
    Route::put('relawan/penerimaan-logistik/{penerimaanLogistik}', [PenerimaanLogistikController::class, 'update'])
        ->name('penerimaan-logistik.update');
});

// DAHIF-16
Route::middleware(['auth', 'peran:Admin BPBD'])->group(function () {
    Route::get('admin/distribusi-bantuan', [DistribusiBantuanController::class, 'rekapAdmin'])
        ->name('admin.distribusi-bantuan.index');
    Route::get('admin/distribusi-bantuan/export', [DistribusiBantuanController::class, 'exportAdmin'])
        ->name('admin.distribusi-bantuan.export');
});

Route::middleware(['auth', 'peran:Relawan Posko'])->group(function () {
    Route::get('relawan/distribusi-bantuan', [DistribusiBantuanController::class, 'index'])
        ->name('distribusi-bantuan.index');
    Route::post('relawan/distribusi-bantuan', [DistribusiBantuanController::class, 'store'])
        ->name('distribusi-bantuan.store');
    Route::get('relawan/distribusi-bantuan/{distribusi}/edit', [DistribusiBantuanController::class, 'edit'])
        ->name('distribusi-bantuan.edit');
    Route::put('relawan/distribusi-bantuan/{distribusi}', [DistribusiBantuanController::class, 'update'])
        ->name('distribusi-bantuan.update');
    Route::delete('relawan/distribusi-bantuan/{distribusi}', [DistribusiBantuanController::class, 'destroy'])
        ->name('distribusi-bantuan.destroy');
});

// DAHIF-13
Route::middleware(['auth', 'peran:Admin BPBD'])->group(function () {
    Route::resource('admin/pengumuman', PengumumanController::class)
        ->except(['show'])
        ->parameters(['pengumuman' => 'pengumuman'])
        ->names('pengumuman');
});
Route::get('/pengumuman', [PengumumanPublikController::class, 'index'])
    ->name('pengumuman-publik.index');

    // DAHIF-11
Route::middleware('auth')->group(function () {
    Route::get('relawan/pengungsi/{pengungsi}/kondisi-medis', [\App\Http\Controllers\KondisiMedisController::class, 'index'])
        ->middleware('peran:Admin BPBD,Relawan Posko')
        ->name('kondisi-medis.index');

    Route::middleware('peran:Relawan Posko')->group(function () {
        Route::post('relawan/pengungsi/{pengungsi}/kondisi-medis', [\App\Http\Controllers\KondisiMedisController::class, 'store'])->name('kondisi-medis.store');
        Route::put('relawan/kondisi-medis/{kondisiMedis}', [\App\Http\Controllers\KondisiMedisController::class, 'update'])->name('kondisi-medis.update');
        Route::delete('relawan/kondisi-medis/{kondisiMedis}', [\App\Http\Controllers\KondisiMedisController::class, 'destroy'])->name('kondisi-medis.destroy');
    });
});

// DAHIF-14
Route::middleware(['auth', 'peran:Admin BPBD'])->group(function () {
    Route::resource('admin/kontak-layanan', KontakLayananController::class)
        ->only(['index', 'create', 'store', 'edit', 'update', 'destroy'])
        ->parameters(['kontak-layanan' => 'kontakLayanan'])
        ->names('kontak-layanan');
});
Route::get('/kontak-layanan', [KontakLayananPublikController::class, 'index'])
    ->name('kontak-layanan-publik.index');

    // DAHIF-18
        Route::middleware(['auth', 'peran:Admin BPBD'])->group(function () {
        Route::prefix('verifikasi-laporan')->name('verifikasi-laporan.')->group(function () {
        Route::get('/', [VerifikasiLaporanController::class, 'index'])->name('index');
        Route::get('/{laporan}', [VerifikasiLaporanController::class, 'show'])->name('show');
        Route::post('/{laporan}', [VerifikasiLaporanController::class, 'store'])->name('store');
        Route::put('/{laporan}', [VerifikasiLaporanController::class, 'update'])->name('update');
        Route::delete('/{laporan}', [VerifikasiLaporanController::class, 'destroy'])->name('destroy');
    });
});

// DAHIF-12
Route::middleware('auth')->group(function () {
    Route::get('relawan/pengungsi/{pengungsi}/kontak-darurat', [\App\Http\Controllers\KontakDaruratController::class, 'index'])
        ->middleware('peran:Admin BPBD,Relawan Posko')
        ->name('kontak-darurat.index');

    Route::middleware('peran:Relawan Posko')->group(function () {
        Route::post('relawan/pengungsi/{pengungsi}/kontak-darurat', [\App\Http\Controllers\KontakDaruratController::class, 'store'])
            ->name('kontak-darurat.store');
        Route::put('relawan/kontak-darurat/{kontakDarurat}', [\App\Http\Controllers\KontakDaruratController::class, 'update'])
            ->name('kontak-darurat.update');
        Route::delete('relawan/kontak-darurat/{kontakDarurat}', [\App\Http\Controllers\KontakDaruratController::class, 'destroy'])
            ->name('kontak-darurat.destroy');
    });
});

