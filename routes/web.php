<?php

use App\Http\Controllers\Auth\LoginController;
use App\Http\Controllers\DashboardController;
use App\Http\Controllers\KodeRekeningController;
use App\Http\Controllers\LembagaController;
use App\Http\Controllers\NphdController;
use App\Http\Controllers\NphdDocumentController;
use App\Http\Controllers\PenggunaController;
use App\Http\Controllers\PptkController;
use App\Http\Controllers\ProposalController;
use App\Http\Controllers\ProposalExportController;
use App\Http\Controllers\ProposalImportController;
use App\Http\Controllers\WilayahController;
use Illuminate\Support\Facades\Route;

Route::get('/', function () {
    return redirect()->route(auth()->check() ? 'dashboard' : 'login');
})->name('home');

Route::middleware('guest')->group(function () {
    Route::get('login', [LoginController::class, 'create'])->name('login');
    Route::post('login', [LoginController::class, 'store']);
});

Route::middleware('auth')->group(function () {
    Route::get('dashboard', [DashboardController::class, 'index'])->name('dashboard');

    Route::get('lembaga', [LembagaController::class, 'index'])->name('lembaga.index');
    Route::get('lembaga/{lembaga}', [LembagaController::class, 'show'])
        ->where('lembaga', '[a-z0-9\-]+')
        ->name('lembaga.show');

    Route::get('nphd', [NphdController::class, 'index'])->name('nphd.index');
    Route::middleware('can:admin')->group(function () {
        Route::post('nphd/kepala-bagian', [NphdController::class, 'storeKepalaBagian'])
            ->name('nphd.kepala-bagian.store');
        Route::patch('nphd/kepala-bagian/{kepalaBagian}', [NphdController::class, 'updateKepalaBagian'])
            ->name('nphd.kepala-bagian.update');
        Route::post('nphd/pptk', [PptkController::class, 'store'])->name('nphd.pptk.store');
        Route::patch('nphd/pptk/{pptk}', [PptkController::class, 'update'])->name('nphd.pptk.update');
        Route::delete('nphd/pptk/{pptk}', [PptkController::class, 'destroy'])->name('nphd.pptk.destroy');
        Route::post('nphd/bendahara-pengeluaran-pembantu', [NphdController::class, 'storeBendahara'])
            ->name('nphd.bendahara.store');
        Route::patch('nphd/bendahara-pengeluaran-pembantu/{bendahara}', [NphdController::class, 'updateBendahara'])
            ->name('nphd.bendahara.update');
        Route::post('nphd/sk', [NphdController::class, 'storeDataSk'])->name('nphd.sk.store');
        Route::patch('nphd/sk/{dataSk}', [NphdController::class, 'updateDataSk'])->name('nphd.sk.update');
        Route::patch('nphd/kode-rekening/perangkat-daerah', [KodeRekeningController::class, 'updateKodePerangkatDaerah'])
            ->name('nphd.kode-rekening.perangkat-daerah.update');
        Route::patch('nphd/kode-rekening/belanja', [KodeRekeningController::class, 'updateKodeRekeningBelanja'])
            ->name('nphd.kode-rekening.belanja.update');
        Route::post('nphd/sub-kegiatan', [KodeRekeningController::class, 'storeSubKegiatan'])
            ->name('nphd.sub-kegiatan.store');
        Route::patch('nphd/sub-kegiatan/{subKegiatan}', [KodeRekeningController::class, 'updateSubKegiatan'])
            ->name('nphd.sub-kegiatan.update');
        Route::delete('nphd/sub-kegiatan/{subKegiatan}', [KodeRekeningController::class, 'destroySubKegiatan'])
            ->name('nphd.sub-kegiatan.destroy');
    });

    Route::get('proposal', [ProposalController::class, 'index'])->name('proposal.index');
    Route::get('proposal/create', [ProposalController::class, 'create'])->name('proposal.create');
    Route::get('proposal/cek-skt', [ProposalController::class, 'cekSkt'])->name('proposal.cek-skt');
    Route::middleware('can:admin')->group(function () {
        Route::patch('lembaga/{lembaga}/nik-ketua', [LembagaController::class, 'updateNikKetua'])
            ->where('lembaga', '[a-z0-9\-]+')
            ->name('lembaga.nik-ketua.update');
        Route::post('proposal/import', [ProposalImportController::class, 'store'])->name('proposal.import');
        Route::get('proposal/import/template/{format}', [ProposalImportController::class, 'template'])
            ->whereIn('format', ['xlsx', 'csv'])
            ->name('proposal.import.template');
        Route::get('proposal/export/{format}', [ProposalExportController::class, 'export'])
            ->whereIn('format', ['xlsx', 'csv'])
            ->name('proposal.export');
        Route::get('proposal/{proposal}/nphd', [NphdDocumentController::class, 'show'])
            ->where('proposal', '[a-z0-9\-]+')
            ->name('proposal.nphd.show');
    });
    Route::post('proposal', [ProposalController::class, 'store'])->name('proposal.store');
    Route::get('proposal/{proposal}', [ProposalController::class, 'show'])
        ->where('proposal', '[a-z0-9\-]+')
        ->name('proposal.show');
    Route::patch('proposal/{proposal}/progres', [ProposalController::class, 'updateProgres'])
        ->where('proposal', '[a-z0-9\-]+')
        ->name('proposal.progres.update');

    Route::get('wilayah/desa/{kode}', [WilayahController::class, 'desa'])
        ->where('kode', '3506[0-9]{3}')
        ->name('wilayah.desa');

    Route::middleware('can:admin')->group(function () {
        Route::get('pengguna', [PenggunaController::class, 'index'])->name('pengguna.index');
        Route::post('pengguna', [PenggunaController::class, 'store'])->name('pengguna.store');
        Route::patch('pengguna/{user}', [PenggunaController::class, 'update'])->name('pengguna.update');
        Route::delete('pengguna/{user}', [PenggunaController::class, 'destroy'])->name('pengguna.destroy');
    });

    Route::post('logout', [LoginController::class, 'destroy'])->name('logout');
});
