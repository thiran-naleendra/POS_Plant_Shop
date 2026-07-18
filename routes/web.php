<?php

use App\Http\Controllers\App\DashboardController;
use App\Http\Controllers\App\CategoryController;
use App\Http\Controllers\App\InventoryController;
use App\Http\Controllers\App\PageController;
use App\Http\Controllers\App\PosController;
use App\Http\Controllers\App\ProductController;
use App\Http\Controllers\App\PurchaseController;
use App\Http\Controllers\App\ReportsController;
use App\Http\Controllers\App\SalesController;
use App\Http\Controllers\App\SettingController;
use App\Http\Controllers\App\SupplierController;
use App\Http\Controllers\App\UserController;
use App\Http\Controllers\Auth\LoginController;
use App\Http\Controllers\Auth\RegisterController;
use Illuminate\Support\Facades\Route;

Route::get('/', function () {
    return auth()->check()
        ? redirect()->route('dashboard')
        : redirect()->route('login');
})->name('home');

Route::middleware('guest')->group(function () {
    Route::get('/login', [LoginController::class, 'create'])->name('login');
    Route::post('/login', [LoginController::class, 'store'])->name('login.store');

    Route::get('/register', [RegisterController::class, 'create'])->name('register');
    Route::post('/register', [RegisterController::class, 'store'])->name('register.store');
});

Route::post('/logout', [LoginController::class, 'destroy'])
    ->middleware('auth')
    ->name('logout');

Route::middleware('auth')->group(function () {
    Route::get('/dashboard', DashboardController::class)->name('dashboard');

    Route::middleware('role:Admin,Inventory Staff')->group(function () {
        Route::patch('/categories/{category}/toggle-status', [CategoryController::class, 'toggleStatus'])->name('categories.toggle-status');
        Route::resource('categories', CategoryController::class)->except('show');
    });

    Route::middleware('role:Admin,Manager,Inventory Staff')->group(function () {
        Route::get('/products/barcodes', [ProductController::class, 'barcodes'])->name('products.barcodes');
        Route::get('/products/{product}/barcode-labels', [ProductController::class, 'barcodeLabels'])->name('products.barcode-labels');
        Route::resource('products', ProductController::class)->except('show');

        Route::prefix('inventory')->name('inventory.')->group(function () {
            Route::get('/', [InventoryController::class, 'index'])->name('index');
            Route::get('/history', [InventoryController::class, 'history'])->name('history');
            Route::get('/stock-in', [InventoryController::class, 'stockIn'])->name('stock-in');
            Route::get('/stock-out', [InventoryController::class, 'stockOut'])->name('stock-out');
            Route::get('/adjustment', [InventoryController::class, 'adjustment'])->name('adjustment');
            Route::get('/damaged', [InventoryController::class, 'damaged'])->name('damaged');
            Route::post('/movements', [InventoryController::class, 'store'])->name('movements.store');
        });

        Route::patch('/suppliers/{supplier}/toggle-status', [SupplierController::class, 'toggleStatus'])->name('suppliers.toggle-status');
        Route::resource('suppliers', SupplierController::class)->except('show');

        Route::resource('purchases', PurchaseController::class)->only(['index', 'create', 'store', 'show']);
    });

    Route::prefix('pos')->name('pos.')->middleware('role:Admin,Cashier')->group(function () {
        Route::get('/', [PosController::class, 'index'])->name('index');
        Route::get('/products/search', [PosController::class, 'searchProducts'])->name('products.search');
        Route::post('/sales', [PosController::class, 'store'])->name('sales.store');
        Route::get('/sales/{sale}/receipt', [PosController::class, 'receipt'])->name('sales.receipt');
    });

    Route::prefix('sales')->name('sales.')->middleware('role:Admin,Manager,Cashier')->group(function () {
        Route::get('/', [SalesController::class, 'index'])->name('index');
        Route::get('/{sale}', [SalesController::class, 'show'])->name('show');
    });

    Route::prefix('reports')->name('reports.')->group(function () {
        Route::get('/', [ReportsController::class, 'index'])
            ->middleware('role:Admin,Manager,Inventory Staff')
            ->name('index');

        Route::middleware('role:Admin,Manager')->group(function () {
            Route::get('/daily-sales', [ReportsController::class, 'dailySales'])->name('daily-sales');
            Route::get('/monthly-sales', [ReportsController::class, 'monthlySales'])->name('monthly-sales');
            Route::get('/date-range-sales', [ReportsController::class, 'dateRangeSales'])->name('date-range-sales');
            Route::get('/purchases', [ReportsController::class, 'purchases'])->name('purchases');
            Route::get('/profit', [ReportsController::class, 'profit'])->name('profit');
            Route::get('/best-selling-products', [ReportsController::class, 'bestSellingProducts'])->name('best-selling-products');
            Route::get('/expenses', [ReportsController::class, 'expenses'])->name('expenses');
            Route::get('/cashier-sales', [ReportsController::class, 'cashierSales'])->name('cashier-sales');
        });

        Route::middleware('role:Admin,Manager,Inventory Staff')->group(function () {
            Route::get('/product-stock', [ReportsController::class, 'productStock'])->name('product-stock');
            Route::get('/low-stock', [ReportsController::class, 'lowStock'])->name('low-stock');
        });
    });

    Route::middleware('role:Admin')->group(function () {
        Route::get('/settings', [SettingController::class, 'edit'])->name('settings.index');
        Route::put('/settings', [SettingController::class, 'update'])->name('settings.update');

        Route::patch('/users/{user}/toggle-status', [UserController::class, 'toggleStatus'])->name('users.toggle-status');
        Route::resource('users', UserController::class)->except('show');
    });
});
