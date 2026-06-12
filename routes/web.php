<?php

use App\Http\Controllers\ReportController;
use Illuminate\Support\Facades\Route;

Route::get('/', function () {
    return redirect()->route('login');
});

Route::middleware([
    'auth:sanctum',
    config('jetstream.auth_session'),
    'verified',
])->group(function () {

    Route::livewire('/dashboard', 'dashboard.index')->name('dashboard');

    Route::livewire('/produk', 'products.index')->name('products');
    Route::livewire('/produk/create', 'products.create')->name('products.create');
    Route::livewire('/produk/{product}', 'products.show')->name('products.show');
    Route::livewire('/produk/{product}/edit', 'products.edit')->name('products.edit');
    Route::get('/products/export-pdf/{start}/{end}', [ReportController::class, 'ProductPrint'])
        ->name('products.export-pdf')
        ->middleware('auth');

    Route::livewire('/barang', 'items.index')->name('items');
    Route::livewire('/barang/{item}/edit', 'items.edit')->name('items.edit');
    Route::livewire('/stok-masuk', 'stok-in.index')->name('incomings');
    Route::livewire('/stok-masuk/create', 'stok-in.create')->name('incomings.create');
    Route::get('/items/export-pdf/{start}/{end}', [ReportController::class, 'ItemPrint'])
        ->name('items.export-pdf')
        ->middleware('auth');

    Route::get('/stok-masuk/export-pdf/{start}/{end}', [ReportController::class, 'StokInPrint'])
        ->name('incomings.export-pdf')
        ->middleware('auth');

    Route::livewire('/kategori-produk', 'categories.index')->name('categories');
    Route::livewire('/kategori-barang', 'category-items.index')->name('category-items');

    Route::livewire('/supplier', 'suppliers.index')->name('suppliers');
    Route::livewire('/supplier/create', 'suppliers.create')->name('suppliers.create');
    Route::livewire('/supplier/{supplier}/edit', 'suppliers.edit')->name('suppliers.edit');
    Route::get('/suppliers/export-pdf/{start}/{end}', [ReportController::class, 'SupplierPrint'])
        ->name('suppliers.export-pdf')
        ->middleware('auth');

    Route::livewire('/kasir', 'cashier.index')->name('cashier');

    Route::livewire('/transaksi', 'transactions.index')->name('transactions');
    Route::get('/transactions/report/{start}/{end}', [ReportController::class, 'TransactionPrint'])
        ->name('transactions.report')
        ->middleware('auth');

});