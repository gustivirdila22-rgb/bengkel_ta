<?php

use Illuminate\Foundation\Auth\EmailVerificationRequest;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Route;
use Inertia\Inertia;

use App\Http\Controllers\Auth\LoginController;
use App\Http\Controllers\Auth\RegisteredWorkshopController;
use App\Http\Controllers\PelangganController;
use App\Http\Controllers\KendaraanController;
use App\Http\Controllers\JasaServisController;
use App\Http\Controllers\KategoriJasaController;
use App\Http\Controllers\SupplierController;
use App\Http\Controllers\KategoriSparepartController;
use App\Http\Controllers\MerekSparepartController;
use App\Http\Controllers\LokasiStokController;

// ========================================
// HALAMAN UTAMA
// ========================================

Route::get('/', function () {
    return Inertia::render('Welcome');
});

// ========================================
// DASHBOARD
// ========================================

Route::get('/dashboard', function () {
    return Inertia::render('Beranda');
})->middleware(['auth', 'verified'])->name('dashboard');

// ========================================
// LOGIN & LOGOUT
// ========================================

Route::get('/login', [LoginController::class, 'create'])
    ->name('login');

Route::post('/login', [LoginController::class, 'store']);

Route::post('/logout', [LoginController::class, 'destroy'])
    ->middleware('auth');

// ========================================
// REGISTER
// ========================================

Route::get('/register', [RegisteredWorkshopController::class, 'create'])
    ->name('register');

Route::post('/register', [RegisteredWorkshopController::class, 'store']);

// ========================================
// KASIR CEPAT
// ========================================

Route::get('/kasir', function () {
    return Inertia::render('KasirCepat');
})->name('kasir');

// ========================================
// TRANSAKSI SERVIS
// ========================================

Route::get('/servis', function () {
    return Inertia::render('Servis');
})->name('servis');

Route::get('/servis/tambah', function () {
    return Inertia::render('TambahServis');
})->name('servis.tambah');

// ========================================
// PELANGGAN & KENDARAAN
// ========================================

Route::resource('pelanggan', PelangganController::class)
    ->only(['index', 'store', 'update', 'destroy']);

Route::resource('kendaraan', KendaraanController::class)
    ->only(['store', 'update', 'destroy']);

// ========================================
// MASTER JASA SERVIS
// ========================================

Route::get('/jasa-servis', [JasaServisController::class, 'index'])
    ->name('jasa-servis.index');

Route::get('/jasa-servis/create', [JasaServisController::class, 'create'])
    ->name('jasa-servis.create');

Route::post('/jasa-servis', [JasaServisController::class, 'store'])
    ->name('jasa-servis.store');

Route::get('/jasa-servis/{jasaServi}/edit', [JasaServisController::class, 'edit'])
    ->name('jasa-servis.edit');

Route::put('/jasa-servis/{jasaServi}', [JasaServisController::class, 'update'])
    ->name('jasa-servis.update');

Route::delete('/jasa-servis/{jasaServi}', [JasaServisController::class, 'destroy'])
    ->name('jasa-servis.destroy');

// ========================================
// KATEGORI JASA
// ========================================

Route::post('/kategori-jasa', [KategoriJasaController::class, 'store'])
    ->name('kategori-jasa.store');

Route::put('/kategori-jasa/{kategoriJasa}', [KategoriJasaController::class, 'update'])
    ->name('kategori-jasa.update');

Route::delete('/kategori-jasa/{kategoriJasa}', [KategoriJasaController::class, 'destroy'])
    ->name('kategori-jasa.destroy');

// ========================================
// PEMBELIAN
// ========================================

Route::get('/pembelian', function () {
    return Inertia::render('Pembelian');
})->name('pembelian.index');

// ========================================
// SPAREPART
// ========================================

Route::get('/sparepart', function () {
    return Inertia::render('Sparepart');
})->name('sparepart.index');

// ========================================
// SUPPLIER
// ========================================

Route::middleware('auth')->group(function () {
    Route::get('/supplier', [SupplierController::class, 'index'])
        ->name('supplier.index');

    Route::get('/supplier/create', [SupplierController::class, 'create'])
        ->name('supplier.create');

    Route::post('/supplier', [SupplierController::class, 'store'])
        ->name('supplier.store');
    Route::delete('/supplier/{supplier}', [SupplierController::class, 'destroy'])
    ->name('supplier.destroy');
    Route::get('/supplier/{supplier}/edit', [SupplierController::class, 'edit'])
    ->name('supplier.edit');
    Route::put('/supplier/{supplier}', [SupplierController::class, 'update'])
        ->name('supplier.update');
    
    // KATEGORI SPAREPART
    Route::get('/kategori-sparepart', [KategoriSparepartController::class, 'index'])
        ->name('kategori-sparepart.index');

    Route::post('/kategori-sparepart', [KategoriSparepartController::class, 'store'])
        ->name('kategori-sparepart.store');

    Route::put('/kategori-sparepart/{kategoriSparepart}', [KategoriSparepartController::class, 'update'])
        ->name('kategori-sparepart.update');

    Route::patch('/kategori-sparepart/{kategoriSparepart}/status', [KategoriSparepartController::class, 'toggleStatus'])
        ->name('kategori-sparepart.status');

    Route::delete('/kategori-sparepart/{kategoriSparepart}', [KategoriSparepartController::class, 'destroy'])
        ->name('kategori-sparepart.destroy');
    Route::get('/merek-sparepart', [MerekSparepartController::class, 'index'])
    ->name('merek-sparepart.index');

    Route::post('/merek-sparepart', [MerekSparepartController::class, 'store'])
        ->name('merek-sparepart.store');

    Route::put('/merek-sparepart/{merekSparepart}', [MerekSparepartController::class, 'update'])
        ->name('merek-sparepart.update');

    Route::patch('/merek-sparepart/{merekSparepart}/status', [MerekSparepartController::class, 'toggleStatus'])
        ->name('merek-sparepart.status');

    Route::delete('/merek-sparepart/{merekSparepart}', [MerekSparepartController::class, 'destroy'])
        ->name('merek-sparepart.destroy');

    // LOKASI STOK
    Route::get('/lokasi-stok', [LokasiStokController::class, 'index'])
        ->name('lokasi-stok.index');

    Route::post('/lokasi-stok', [LokasiStokController::class, 'store'])
        ->name('lokasi-stok.store');

    Route::put('/lokasi-stok/{lokasiStok}', [LokasiStokController::class, 'update'])
        ->name('lokasi-stok.update');

    Route::patch('/lokasi-stok/{lokasiStok}/status', [LokasiStokController::class, 'toggleStatus'])
        ->name('lokasi-stok.status');

    Route::delete('/lokasi-stok/{lokasiStok}', [LokasiStokController::class, 'destroy'])
        ->name('lokasi-stok.destroy');
    // LAPORAN
    Route::prefix('laporan')->name('laporan.')->group(function () {
        Route::get('/', function () {
            return Inertia::render('Laporan/Index');
        })->name('index');

        Route::get('/penjualan', function () {
            return Inertia::render('Laporan/Penjualan');
        })->name('penjualan');

        Route::get('/pembelian', function () {
            return Inertia::render('Laporan/Pembelian');
        })->name('pembelian');

        Route::get('/laba-rugi', function () {
            return Inertia::render('Laporan/LabaRugi');
        })->name('laba-rugi');

        Route::get('/stok', function () {
            return Inertia::render('Laporan/Stok');
        })->name('stok');
    });


});

// ========================================
// VERIFIKASI EMAIL
// ========================================

Route::get('/email/verify', function () {
    return Inertia::render('Auth/VerifyEmail', [
        'status' => session('status'),
    ]);
})->middleware('auth')->name('verification.notice');

Route::get('/email/verify/{id}/{hash}', function (EmailVerificationRequest $request) {
    $request->fulfill();

    return redirect('/dashboard');
})->middleware(['auth', 'signed'])->name('verification.verify');

Route::post('/email/verification-notification', function (Request $request) {
    if ($request->user()->hasVerifiedEmail()) {
        return redirect('/dashboard');
    }

    $request->user()->sendEmailVerificationNotification();

    return back()->with('status', 'verification-link-sent');
})->middleware(['auth', 'throttle:6,1'])->name('verification.send');

// ========================================
// MEKANIK
// ========================================

Route::get('/mekanik', function () {
    return Inertia::render('Mekanik');
})->name('mekanik.index');

