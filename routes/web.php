<?php

use App\Http\Controllers\PesananController;
use App\Http\Controllers\StokController;
use Illuminate\Support\Facades\Route;

Route::view('/', 'larisma')->name('home');

Route::prefix('depan')->name('depan.')->group(function (): void {
    Route::get('/pesanan/data', [PesananController::class, 'data'])->name('pesanan.data');
    Route::post('/pesanan', [PesananController::class, 'store'])->name('pesanan.store');
    Route::patch('/pesanan/{id}/pembayaran', [PesananController::class, 'updatePayment'])->name('pesanan.pembayaran');
    Route::patch('/pesanan/{id}/status', [PesananController::class, 'updateStatus'])->name('pesanan.status');
});

Route::prefix('belakang')->name('belakang.')->group(function (): void {
    Route::get('/stok/data', [StokController::class, 'stockData'])->name('stok.data');
    Route::get('/stok', [StokController::class, 'index'])->name('stok.index');
    Route::post('/stok/barang-masuk', [StokController::class, 'storeIncoming'])->name('stok.masuk');
    Route::post('/stok/barang-keluar', [StokController::class, 'storeOutgoing'])->name('stok.keluar');
});
