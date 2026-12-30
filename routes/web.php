<?php

use App\Http\Controllers\AdminReportController;
use App\Http\Controllers\AuthController;
use App\Http\Controllers\DailyCashController;
use App\Http\Controllers\ExpenseController;
use App\Http\Controllers\OrderController;
use Illuminate\Support\Facades\Route;

// Guest auth routes
Route::get('/login', [AuthController::class, 'showLogin'])->name('login');
Route::post('/login', [AuthController::class, 'login'])->name('login.attempt');

// Authenticated routes (both Owner/Admin and Kasir & Operator Produksi)
Route::middleware(['auth', 'role:admin,kasir_operator'])->group(function () {
    Route::post('/logout', [AuthController::class, 'logout'])->name('logout');

    // Home -> Menu 1: Transaksi & Antrean Produksi
    Route::get('/', fn () => redirect()->route('orders.index'));

    // Menu 1: Transaksi & Antrean Produksi
    Route::get('/transaksi', [OrderController::class, 'index'])->name('orders.index');
    Route::get('/transaksi/baru', [OrderController::class, 'create'])->name('orders.create');
    Route::post('/transaksi', [OrderController::class, 'store'])->name('orders.store');
    Route::get('/transaksi/{order}/nota', [OrderController::class, 'receipt'])->name('orders.receipt');
    Route::get('/transaksi/{order}/pdf', [OrderController::class, 'downloadPdf'])->name('orders.pdf');
    Route::patch('/transaksi/{order}/status', [OrderController::class, 'updateStatus'])->name('orders.status');
    Route::patch('/transaksi/{order}/acc', [OrderController::class, 'toggleDesignAcc'])->name('orders.acc');
    Route::patch('/transaksi/{order}/spreadsheet', [OrderController::class, 'toggleSpreadsheet'])->name('orders.spreadsheet');
    Route::post('/transaksi/{order}/bayar', [OrderController::class, 'addPayment'])->name('orders.pay');
    Route::delete('/transaksi/{order}', [OrderController::class, 'destroy'])->name('orders.destroy');

    // Menu 2: Uang Keluar (Pengeluaran Harian)
    Route::get('/uang-keluar', [ExpenseController::class, 'index'])->name('expenses.index');
    Route::post('/uang-keluar', [ExpenseController::class, 'store'])->name('expenses.store');
    Route::delete('/uang-keluar/{expense}', [ExpenseController::class, 'destroy'])->name('expenses.destroy');

    // Menu 3: Kas Harian Kantor (Uang Laci)
    Route::get('/kas-harian', [DailyCashController::class, 'index'])->name('daily-cashes.index');
    Route::post('/kas-harian', [DailyCashController::class, 'store'])->name('daily-cashes.store');

    // Menu 4: Rekap, Profil Toko & Manajemen Pengguna (Admin Only)
    Route::middleware('role:admin')->prefix('rekap')->name('admin.')->group(function () {
        Route::get('/', [AdminReportController::class, 'index'])->name('rekap');
        Route::put('/pengaturan', [AdminReportController::class, 'updateSettings'])->name('settings.update');
        Route::get('/export-excel', [AdminReportController::class, 'exportExcel'])->name('export.excel');
        Route::get('/export-csv', [AdminReportController::class, 'exportCsv'])->name('export.csv');
        Route::post('/users', [AdminReportController::class, 'storeUser'])->name('users.store');
        Route::patch('/users/{user}/toggle', [AdminReportController::class, 'toggleUserActive'])->name('users.toggle');
        Route::delete('/users/{user}', [AdminReportController::class, 'destroyUser'])->name('users.destroy');
    });
});
