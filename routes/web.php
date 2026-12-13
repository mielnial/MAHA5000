<?php

use App\Http\Controllers\StokController;
use Illuminate\Support\Facades\Route;

Route::view('/', 'larisma')->name('home');

Route::prefix('belakang')->name('belakang.')->group(function (): void {
    Route::get('/stok/data', [StokController::class, 'stockData'])->name('stok.data');
    Route::get('/stok', [StokController::class, 'index'])->name('stok.index');
    Route::post('/stok/barang-masuk', [StokController::class, 'storeIncoming'])->name('stok.masuk');
    Route::post('/stok/barang-keluar', [StokController::class, 'storeOutgoing'])->name('stok.keluar');
});
