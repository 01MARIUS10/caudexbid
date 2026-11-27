<?php

use App\Http\Backoffice\Premium\Auction\Product\ProductController;
use Illuminate\Support\Facades\Route;

// Middleware (auth, grade P) : Premium/route.php.
Route::get('lots', [ProductController::class, 'index'])->name('products.index');
Route::get('lots/{product}', [ProductController::class, 'show'])->whereNumber('product')->name('products.show');
