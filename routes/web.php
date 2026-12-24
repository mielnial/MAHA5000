<?php

use App\Http\Controllers\Auth\LoginController;
use App\Http\Controllers\BackupController;
use App\Http\Controllers\OperasionalController;
use App\Http\Controllers\OwnerDashboardController;
use App\Http\Controllers\PesananController;
use App\Http\Controllers\StokController;
use App\Http\Middleware\EnsureRole;
use App\Http\Middleware\EnsureWorkArea;
use Illuminate\Support\Facades\Route;

Route::middleware('guest')->group(function (): void {
    Route::get('/login', [LoginController::class, 'create'])
        ->name('login');

    Route::post('/login', [LoginController::class, 'store'])
        ->name('login.store');

    Route::post('/register', [LoginController::class, 'register'])
        ->name('register.store');
});

Route::middleware('auth')->group(function (): void {
    Route::get('/backup', [BackupController::class, 'export'])
        ->name('backup.export');

    Route::post('/backup', [BackupController::class, 'import'])
        ->name('backup.import');

    Route::post('/profil', [LoginController::class, 'updateProfile'])
        ->name('profile.update');

    Route::post('/logout', [LoginController::class, 'destroy'])
        ->name('logout');

});

Route::redirect('/', '/depan');

Route::prefix('depan')
    ->name('depan.')
    ->middleware([
        'auth',
        EnsureRole::class.':pegawai',
        EnsureWorkArea::class.':front',
    ])
    ->group(function (): void {
        Route::view('/', 'larisma')->name('home');
        Route::view('/pesanan', 'larisma')->name('orders');
        Route::view('/kasir', 'larisma')->name('cashier');

        Route::get('/pesanan/data', [PesananController::class, 'data'])
            ->name('pesanan.data');

        Route::post('/pesanan', [PesananController::class, 'store'])
            ->name('pesanan.store');

        Route::patch('/pesanan/{id}/pembayaran', [PesananController::class, 'updatePayment'])
            ->name('pesanan.pembayaran');

        Route::patch('/pesanan/{id}/status', [PesananController::class, 'updateStatus'])
            ->name('pesanan.status');
    });

Route::get('/owner', [OwnerDashboardController::class, 'index'])
    ->middleware([
        'auth',
        EnsureRole::class.':owner',
    ])
    ->name('owner.dashboard');

Route::prefix('belakang')
    ->name('belakang.')
    ->middleware([
        'auth',
        EnsureRole::class.':pegawai',
        EnsureWorkArea::class.':back',
    ])
    ->group(function (): void {
        Route::view('/', 'larisma')->name('home');
        Route::view('/operasional', 'larisma')->name('operations');

        Route::get('/operasional/data', [OperasionalController::class, 'orders'])
            ->name('operasional.data');

        Route::patch('/pesanan/{id}/status', [OperasionalController::class, 'updateStatus'])
            ->name('pesanan.status');

        Route::get('/stok/data', [StokController::class, 'stockData'])
            ->name('stok.data');

        Route::get('/stok/riwayat', [StokController::class, 'stockHistory'])
            ->name('stok.riwayat');

        Route::post('/stok/katalog', [StokController::class, 'storeItem'])
            ->name('stok.katalog.store');

        Route::patch('/stok/katalog/{barang}', [StokController::class, 'updateItem'])
            ->name('stok.katalog.update');

        Route::delete('/stok/katalog/{barang}', [StokController::class, 'destroyItem'])
            ->name('stok.katalog.destroy');

        Route::get('/stok', [StokController::class, 'index'])
            ->name('stok.index');

        Route::post('/stok/barang-masuk', [StokController::class, 'storeIncoming'])
            ->name('stok.masuk');

        Route::post('/stok/barang-keluar', [StokController::class, 'storeOutgoing'])
            ->name('stok.keluar');
    });

Route::prefix('owner')
    ->name('owner.')
    ->middleware([
        'auth',
        EnsureRole::class.':owner',
    ])
    ->group(function (): void {
        Route::get('/transaksi/export', [OwnerDashboardController::class, 'exportTransactions'])->name('transactions.export');
        Route::get('/transaksi/export/pdf', [OwnerDashboardController::class, 'exportTransactionsPdf'])
            ->name('transactions.export.pdf');
        Route::get('/laporan/export/pdf', [OwnerDashboardController::class, 'exportReportPdf'])
            ->name('reports.export.pdf');
        Route::get('/laporan/export/excel', [OwnerDashboardController::class, 'exportReportExcel'])
            ->name('reports.export.excel');
        Route::get('/transaksi', [OwnerDashboardController::class, 'transactions'])->name('transactions');
        Route::get('/pengeluaran', [OwnerDashboardController::class, 'expenses'])->name('expenses');
        Route::get('/pengeluaran/export/excel', [OwnerDashboardController::class, 'exportExpensesExcel'])
            ->name('expenses.export.excel');
        Route::get('/pengeluaran/export/pdf', [OwnerDashboardController::class, 'exportExpensesPdf'])
            ->name('expenses.export.pdf');
        Route::get('/laporan', [OwnerDashboardController::class, 'reports'])->name('reports');
        Route::get('/pegawai', [OwnerDashboardController::class, 'staff'])->name('staff');
        Route::patch('/pegawai/{id}/status', [OwnerDashboardController::class, 'toggleStaffStatus'])->name('staff.toggle-status');
    });
