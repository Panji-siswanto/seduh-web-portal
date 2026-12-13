<?php

use App\Http\Controllers\InvoiceController;
use App\Http\Controllers\ProfileController;
use App\Models\Product;
use Illuminate\Support\Facades\Route;

Route::middleware(['auth', 'verified'])->group(function () {
    Route::view('/catalogue', 'catalogue')->name('catalogue');
    Route::view('/shop', 'catalogue')->name('shop');

    Route::get('/catalogue/{product:slug}', function (Product $product) {
        abort_unless($product->is_active, 404);

        return view('customer.product-show', ['product' => $product]);
    })->name('catalogue.show');

    Route::get('/cart', fn () => view('customer.bag-and-orders', [
        'initialStage' => (string) request()->query('stage', 'cart'),
    ]))->name('cart');
    Route::view('/addresses', 'customer.addresses')->name('addresses');
    Route::view('/checkout', 'customer.checkout')->name('checkout');
    Route::get('/orders', fn () => view('customer.bag-and-orders', [
        'initialStage' => (string) request()->query('stage', 'all'),
    ]))->name('orders.index');
    Route::get('/orders/{order:order_number}/invoice', InvoiceController::class)->name('orders.invoice');
});

Route::middleware('auth')->group(function () {
    Route::get('/profile', [ProfileController::class, 'edit'])->name('profile.edit');
    Route::patch('/profile', [ProfileController::class, 'update'])->name('profile.update');
    Route::delete('/profile', [ProfileController::class, 'destroy'])->name('profile.destroy');
});