
<?php

use App\Http\Controllers\Auth\LoginController;
use App\Http\Controllers\Auth\RegisteredWorkshopController;
use App\Http\Controllers\JasaServisController;
use App\Http\Controllers\KasirTransaksiController;
use App\Http\Controllers\KategoriBiayaController;
use App\Http\Controllers\KategoriJasaController;
use App\Http\Controllers\KategoriSparepartController;
use App\Http\Controllers\KendaraanController;
use App\Http\Controllers\LokasiStokController;
use App\Http\Controllers\MekanikController;
use App\Http\Controllers\MerekSparepartController;
use App\Http\Controllers\MerkKendaraanController;
use App\Http\Controllers\PelangganController;
use App\Http\Controllers\SatuanSparepartController;
use App\Http\Controllers\SparepartController;
use App\Http\Controllers\SupplierController;
use App\Models\KasirPembayaran;
use App\Models\Kendaraan;
use App\Models\Pelanggan;
use Illuminate\Foundation\Auth\EmailVerificationRequest;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Route;
use Inertia\Inertia;

// ========================================
// HALAMAN UTAMA
// ========================================

Route::get('/', function () {
    return Inertia::render('Welcome');
});

// ========================================
// DASHBOARD
// ========================================

Route::get('/dashboard', function (Request $request) {
    $accountTotals = KasirPembayaran::query()
        ->where('user_id', $request->user()->id)
        ->select('akun_tujuan', DB::raw('SUM(jumlah) as total'))
        ->groupBy('akun_tujuan')
        ->pluck('total', 'akun_tujuan');

    return Inertia::render('Beranda', [
        'workshopName' => $request->user()->workshop_name,
        'kasirAccounts' => collect([
            'qris_bengkel' => 'QRIS Bengkel',
            'bank_operasional' => 'Bank Operasional',
            'kas_bengkel' => 'Kas Bengkel',
        ])->map(fn (string $label, string $code): array => [
            'code' => $code,
            'label' => $label,
            'amount' => (float) $accountTotals->get($code, 0),
        ])->values(),
    ]);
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

Route::middleware('auth')->prefix('kasir')->name('kasir.')->group(function () {
    Route::get('/', [KasirTransaksiController::class, 'index'])
        ->name('index');

    Route::post('/checkout', [KasirTransaksiController::class, 'checkout'])
        ->name('checkout');
});

// ========================================
// TRANSAKSI SERVIS
// ========================================

Route::get('/servis', function () {
    return Inertia::render('Servis');
})->middleware('auth')->name('servis');

Route::get('/servis/tambah', function (Request $request) {
    $userId = $request->user()->id;

    return Inertia::render('TambahServis', [
        'pelangganList' => Pelanggan::where('user_id', $userId)
            ->orderBy('nama')
            ->pluck('nama'),
        'daftarKendaraan' => Kendaraan::where('user_id', $userId)
            ->orderBy('nomor_polisi')
            ->get()
            ->map(fn (Kendaraan $kendaraan): string => trim(
                "{$kendaraan->merek} {$kendaraan->tipe} - {$kendaraan->nomor_polisi}"
            )),
    ]);
})->middleware('auth')->name('servis.tambah');

// ========================================
// PELANGGAN & KENDARAAN
// ========================================

Route::resource('pelanggan', PelangganController::class)
    ->only(['index', 'store', 'update', 'destroy'])
    ->middleware('auth');

Route::resource('kendaraan', KendaraanController::class)
    ->only(['store', 'update', 'destroy'])
    ->middleware('auth');

// ========================================
// MASTER JASA SERVIS
// ========================================

Route::get('/jasa-servis', [JasaServisController::class, 'index'])
    ->middleware('auth')
    ->name('jasa-servis.index');

Route::get('/jasa-servis/create', [JasaServisController::class, 'create'])
    ->middleware('auth')
    ->name('jasa-servis.create');

Route::post('/jasa-servis', [JasaServisController::class, 'store'])
    ->middleware('auth')
    ->name('jasa-servis.store');

Route::get('/jasa-servis/{jasaServi}/edit', [JasaServisController::class, 'edit'])
    ->middleware('auth')
    ->name('jasa-servis.edit');

Route::put('/jasa-servis/{jasaServi}', [JasaServisController::class, 'update'])
    ->middleware('auth')
    ->name('jasa-servis.update');

Route::delete('/jasa-servis/{jasaServi}', [JasaServisController::class, 'destroy'])
    ->middleware('auth')
    ->name('jasa-servis.destroy');

// ========================================
// KATEGORI JASA
// ========================================

Route::post('/kategori-jasa', [KategoriJasaController::class, 'store'])
    ->middleware('auth')
    ->name('kategori-jasa.store');

Route::put('/kategori-jasa/{kategoriJasa}', [KategoriJasaController::class, 'update'])
    ->middleware('auth')
    ->name('kategori-jasa.update');

Route::delete('/kategori-jasa/{kategoriJasa}', [KategoriJasaController::class, 'destroy'])
    ->middleware('auth')
    ->name('kategori-jasa.destroy');

// ========================================
// PEMBELIAN
// ========================================

Route::get('/pembelian', function () {
    return Inertia::render('Pembelian');
})->middleware('auth')->name('pembelian.index');

// ========================================
// SPAREPART
// ========================================

Route::middleware('auth')->group(function () {
    Route::get('/sparepart', [SparepartController::class, 'index'])
        ->name('sparepart.index');

    Route::get('/sparepart/create', [SparepartController::class, 'create'])
        ->name('sparepart.create');

    Route::post('/sparepart', [SparepartController::class, 'store'])
        ->name('sparepart.store');

    Route::get('/sparepart/{sparepart}/edit', [SparepartController::class, 'edit'])
        ->name('sparepart.edit');

    Route::put('/sparepart/{sparepart}', [SparepartController::class, 'update'])
        ->name('sparepart.update');

    Route::delete('/sparepart/{sparepart}', [SparepartController::class, 'destroy'])
        ->name('sparepart.destroy');
});

// ========================================
// SUPPLIER, KATEGORI, LOKASI, LAPORAN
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

    // MEREK SPAREPART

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

    // KATEGORI BIAYA

    Route::get('/kategori-biaya', [KategoriBiayaController::class, 'index'])
        ->name('kategori-biaya.index');

    Route::post('/kategori-biaya', [KategoriBiayaController::class, 'store'])
        ->name('kategori-biaya.store');

    Route::put('/kategori-biaya/{kategoriBiaya}', [KategoriBiayaController::class, 'update'])
        ->name('kategori-biaya.update');

    Route::patch('/kategori-biaya/{kategoriBiaya}/status', [KategoriBiayaController::class, 'toggleStatus'])
        ->name('kategori-biaya.status');

    Route::delete('/kategori-biaya/{kategoriBiaya}', [KategoriBiayaController::class, 'destroy'])
        ->name('kategori-biaya.destroy');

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
// MEKANIK
// ========================================

Route::middleware('auth')->group(function () {

    Route::get('/mekanik', [MekanikController::class, 'index'])
        ->name('mekanik.index');

    Route::post('/mekanik', [MekanikController::class, 'store'])
        ->name('mekanik.store');

    Route::put('/mekanik/{id}', [MekanikController::class, 'update'])
        ->name('mekanik.update');

    Route::patch('/mekanik/{id}/status', [MekanikController::class, 'toggleStatus'])
        ->name('mekanik.status');

    Route::delete('/mekanik/{id}', [MekanikController::class, 'destroy'])
        ->name('mekanik.destroy');
});

// ========================================
// SATUAN SPAREPART
// ========================================

Route::get('/satuan-sparepart', [SatuanSparepartController::class, 'index'])
    ->middleware('auth')
    ->name('satuan-sparepart.index');

Route::post('/satuan-sparepart', [SatuanSparepartController::class, 'store'])
    ->middleware('auth')
    ->name('satuan-sparepart.store');

Route::put('/satuan-sparepart/{satuanSparepart}', [SatuanSparepartController::class, 'update'])
    ->middleware('auth')
    ->name('satuan-sparepart.update');

Route::patch('/satuan-sparepart/{satuanSparepart}/status', [SatuanSparepartController::class, 'toggleStatus'])
    ->middleware('auth')
    ->name('satuan-sparepart.toggle-status');

Route::delete('/satuan-sparepart/{satuanSparepart}', [SatuanSparepartController::class, 'destroy'])
    ->middleware('auth')
    ->name('satuan-sparepart.destroy');

// ========================================
// MERK KENDARAAN
// ========================================

Route::get('/merk-kendaraan', [MerkKendaraanController::class, 'index'])
    ->middleware('auth')
    ->name('merk-kendaraan.index');

Route::post('/merk-kendaraan', [MerkKendaraanController::class, 'store'])
    ->middleware('auth')
    ->name('merk-kendaraan.store');

Route::put('/merk-kendaraan/{merkKendaraan}', [MerkKendaraanController::class, 'update'])
    ->middleware('auth')
    ->name('merk-kendaraan.update');

Route::patch('/merk-kendaraan/{merkKendaraan}/status', [MerkKendaraanController::class, 'toggleStatus'])
    ->middleware('auth')
    ->name('merk-kendaraan.toggle-status');

Route::delete('/merk-kendaraan/{merkKendaraan}', [MerkKendaraanController::class, 'destroy'])
    ->middleware('auth')
    ->name('merk-kendaraan.destroy');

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
