<?php

use App\Http\Controllers\Auth\AuthController;
use App\Http\Controllers\CategoryController;
use App\Http\Controllers\DashboardController;
use App\Http\Controllers\KitchenController;
use App\Http\Controllers\PosController;
use App\Http\Controllers\ProductController;
use App\Http\Controllers\SalesReportController;
use App\Http\Controllers\SettingController;
use App\Http\Controllers\UserController;
use App\Models\Product;
use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\Route;
use Illuminate\Support\Facades\Schema;

Route::get('/_init', function () {
    if (! getenv('VERCEL')) {
        abort(404);
    }

    try {
        if (! Schema::hasTable('users')) {
            Artisan::call('migrate', ['--force' => true]);
        }

        if (User::count() === 0) {
            Artisan::call('db:seed', ['--force' => true]);
        }

        return response()->json([
            'status' => 'ok',
            'users' => User::count(),
            'products' => Product::count(),
        ]);
    } catch (Throwable $e) {
        return response()->json([
            'status' => 'error',
            'message' => $e->getMessage(),
            'location' => $e->getFile().':'.$e->getLine(),
            'pgsql_loaded' => extension_loaded('pdo_pgsql'),
            'has_db_url' => (bool) (getenv('POSTGRES_URL') ?: getenv('DATABASE_URL')),
        ], 500);
    }
});

Route::get('/', function (Request $request) {
    if (! $request->user()) {
        return redirect()->route('login');
    }

    if ($request->user()->isChef()) {
        return redirect()->route('kitchen.index');
    }

    return redirect()->route('dashboard');
});

Route::middleware('guest')->group(function () {
    Route::get('/login', [AuthController::class, 'showLogin'])->name('login');
    Route::post('/login', [AuthController::class, 'login'])->name('login.attempt');
});

Route::middleware(['auth', 'active'])->group(function () {
    Route::post('/logout', [AuthController::class, 'logout'])->name('logout');

    // Menu Antrian Dapur (Khusus Koki, serta dapat dipantau Super User, Admin, Pegawai)
    Route::middleware('role:super_user,admin,staff,chef')->group(function () {
        Route::get('/kitchen', [KitchenController::class, 'index'])->name('kitchen.index');
        Route::get('/kitchen/poll', [KitchenController::class, 'poll'])->name('kitchen.poll');
        Route::patch('/kitchen/{order}/status', [KitchenController::class, 'updateStatus'])->name('kitchen.update-status');
    });

    // Menu Dashboard & Kasir POS (Super User, Admin, Pegawai Biasa — Koki tidak dapat mengakses)
    Route::middleware('role:super_user,admin,staff')->group(function () {
        Route::get('/dashboard', [DashboardController::class, 'index'])->name('dashboard');

        Route::get('/pos', [PosController::class, 'index'])->name('pos.index');
        Route::post('/pos/orders', [PosController::class, 'store'])->name('pos.orders.store');
        Route::get('/pos/orders/{order}/receipt', [PosController::class, 'receipt'])->name('pos.receipt');
    });

    // Menu Edit Produk & Kategori + Menu Rekap Penjualan (Super User & Admin)
    Route::middleware('role:super_user,admin')->group(function () {
        Route::resource('products', ProductController::class)->except(['show']);
        Route::patch('/products/{product}/toggle', [ProductController::class, 'toggleAvailability'])->name('products.toggle');

        Route::resource('categories', CategoryController::class)->only(['index', 'store', 'update', 'destroy']);

        Route::get('/reports', [SalesReportController::class, 'index'])->name('reports.index');
        Route::get('/reports/export', [SalesReportController::class, 'exportCsv'])->name('reports.export');
        Route::patch('/reports/orders/{order}/cancel', [SalesReportController::class, 'cancel'])->name('reports.orders.cancel');
    });

    // Menu Kelola Pengguna & Pengaturan (Khusus Super User)
    Route::middleware('role:super_user')->group(function () {
        Route::resource('users', UserController::class)->only(['index', 'store', 'update', 'destroy']);
        Route::get('/settings', [SettingController::class, 'index'])->name('settings.index');
        Route::put('/settings', [SettingController::class, 'update'])->name('settings.update');
    });
});
