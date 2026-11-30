<?php

use App\Http\Controllers\AuthController;
use App\Http\Controllers\Inventory\InitialStockController;
use App\Http\Controllers\Inventory\StockAdjustmentController;
use App\Http\Controllers\Inventory\StockHistoryController;
use App\Http\Controllers\Inventory\StockInController;
use App\Http\Controllers\Inventory\StockOutController;
use App\Http\Controllers\Inventory\StockOverviewController;
use App\Http\Controllers\Inventory\StockReversalController;
use App\Http\Controllers\Master\BranchController;
use App\Http\Controllers\Master\CategoryController;
use App\Http\Controllers\Master\ProductController;
use App\Http\Controllers\Master\SupplierController;
use App\Http\Controllers\Master\UnitController;
use App\Http\Controllers\Master\WorkUnitController;
use App\Http\Controllers\Sales\SaleCancellationController;
use App\Http\Controllers\Sales\SaleController;
use App\Http\Controllers\Sales\SaleItemController;
use App\Http\Controllers\Sales\SaleLookupController;
use App\Http\Controllers\Sales\SalePostingController;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Route;

/*
|--------------------------------------------------------------------------
| Web Routes — KoperasiOps
|--------------------------------------------------------------------------
|
| Rute aplikasi operasional koperasi. Seluruh akses dashboard dan modul
| operasional dilindungi oleh middleware auth.
|
*/

// Halaman utama: dialihkan ke dashboard jika sudah login, atau login jika belum
Route::get('/', function () {
    return Auth::check()
        ? redirect()->route('dashboard')
        : redirect()->route('login');
});

// Autentikasi Bendahara (Guest Only)
Route::middleware('guest')->group(function () {
    Route::get('/login', [AuthController::class, 'showLoginForm'])->name('login');
    Route::post('/login', [AuthController::class, 'login'])->name('login.attempt');
});

// Area Operasional (Khusus Bendahara yang Terautentikasi)
Route::middleware('auth')->group(function () {
    Route::post('/logout', [AuthController::class, 'logout'])->name('logout');

    Route::get('/dashboard', function () {
        $stats = [
            'products_count' => \App\Models\Product::count(),
            'categories_count' => \App\Models\Category::count(),
            'units_count' => \App\Models\Unit::count(),
            'branches_count' => \App\Models\Branch::count(),
            'work_units_count' => \App\Models\WorkUnit::count(),
            'suppliers_count' => \App\Models\Supplier::count(),
        ];
        return view('dashboard', compact('stats'));
    })->name('dashboard');

    // Modul Master Data (Tahap 2)
    Route::prefix('master')->name('master.')->group(function () {
        // Categories
        Route::get('categories/trash', [CategoryController::class, 'trash'])->name('categories.trash');
        Route::post('categories/{id}/restore', [CategoryController::class, 'restore'])->name('categories.restore');
        Route::resource('categories', CategoryController::class)->except(['show']);

        // Units
        Route::get('units/trash', [UnitController::class, 'trash'])->name('units.trash');
        Route::post('units/{id}/restore', [UnitController::class, 'restore'])->name('units.restore');
        Route::resource('units', UnitController::class)->except(['show']);

        // Branches
        Route::get('branches/trash', [BranchController::class, 'trash'])->name('branches.trash');
        Route::post('branches/{id}/restore', [BranchController::class, 'restore'])->name('branches.restore');
        Route::resource('branches', BranchController::class)->except(['show']);

        // Work Units
        Route::get('work-units/trash', [WorkUnitController::class, 'trash'])->name('work-units.trash');
        Route::post('work-units/{id}/restore', [WorkUnitController::class, 'restore'])->name('work-units.restore');
        Route::resource('work-units', WorkUnitController::class)->except(['show']);

        // Suppliers
        Route::get('suppliers/trash', [SupplierController::class, 'trash'])->name('suppliers.trash');
        Route::post('suppliers/{id}/restore', [SupplierController::class, 'restore'])->name('suppliers.restore');
        Route::resource('suppliers', SupplierController::class)->except(['show']);

        // Products
        Route::get('products/trash', [ProductController::class, 'trash'])->name('products.trash');
        Route::post('products/{id}/restore', [ProductController::class, 'restore'])->name('products.restore');
        Route::resource('products', ProductController::class)->except(['show']);
    });

    // Modul Persediaan & Ledger Mutasi Stok (Tahap 3)
    Route::prefix('inventory')->name('inventory.')->group(function () {
        // Stock Overview (Monitoring Saldo & Low-Stock Alert)
        Route::get('overview', [StockOverviewController::class, 'index'])->name('overview');

        // Initial Stock (Inisialisasi Saldo Awal)
        Route::get('initial-stock', [InitialStockController::class, 'create'])->name('initial-stock.create');
        Route::post('initial-stock', [InitialStockController::class, 'store'])->name('initial-stock.store');

        // Stock In (Pembelian Tunggal & Batch)
        Route::get('in', [StockInController::class, 'create'])->name('in.create');
        Route::post('in', [StockInController::class, 'store'])->name('in.store');
        Route::post('in/batch', [StockInController::class, 'storeBatch'])->name('in.batch');

        // Stock Out (Pemakaian Internal & Donasi)
        Route::get('out', [StockOutController::class, 'create'])->name('out.create');
        Route::post('out', [StockOutController::class, 'store'])->name('out.store');

        // Stock Adjustment (Opname Fisik)
        Route::get('adjustment', [StockAdjustmentController::class, 'create'])->name('adjustment.create');
        Route::post('adjustment', [StockAdjustmentController::class, 'store'])->name('adjustment.store');

        // Reversal (Contra-entry Pembatalan)
        Route::post('mutations/{stockMutation}/reverse', [StockReversalController::class, 'store'])->name('reversal.store');

        // History & Stock Card
        Route::get('history', [StockHistoryController::class, 'index'])->name('history.index');
        Route::get('history/{stockMutation}', [StockHistoryController::class, 'show'])->name('history.show');
        Route::get('card/{product}', [StockHistoryController::class, 'card'])->name('card');
    });

    // Modul Sales & Bon Unit Kerja BNI (Tahap 4)
    Route::prefix('sales')->name('sales.')->group(function () {
        // Lookups JSON (ditempatkan sebelum parameter dinamis {sale})
        Route::get('lookups/work-units', [SaleLookupController::class, 'workUnits'])->name('lookups.work-units');

        // Header & Draft Bon
        Route::get('/', [SaleController::class, 'index'])->name('index');
        Route::get('create', [SaleController::class, 'create'])->name('create');
        Route::post('/', [SaleController::class, 'store'])->name('store');
        Route::get('{sale}/edit', [SaleController::class, 'edit'])->whereNumber('sale')->name('edit');
        Route::get('{sale}', [SaleController::class, 'show'])->whereNumber('sale')->name('show');
        Route::match(['put', 'patch'], '{sale}', [SaleController::class, 'update'])->whereNumber('sale')->name('update');
        Route::delete('{sale}', [SaleController::class, 'destroy'])->whereNumber('sale')->name('destroy');

        // Item Baris Draft Bon
        Route::post('{sale}/items', [SaleItemController::class, 'store'])->whereNumber('sale')->name('items.store');
        Route::match(['put', 'patch'], '{sale}/items/{item}', [SaleItemController::class, 'update'])->whereNumber(['sale', 'item'])->name('items.update');
        Route::delete('{sale}/items/{item}', [SaleItemController::class, 'destroy'])->whereNumber(['sale', 'item'])->name('items.destroy');

        // Posting & Pembatalan Bon
        Route::post('{sale}/post', [SalePostingController::class, 'store'])->whereNumber('sale')->name('post');
        Route::post('{sale}/cancel', [SaleCancellationController::class, 'store'])->whereNumber('sale')->name('cancel');
    });
});
