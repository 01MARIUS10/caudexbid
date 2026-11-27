<?php

use App\Http\Site\Product\ProductController;
use App\Http\Middleware\SetLocale;
use Illuminate\Support\Facades\Route;

// Écran de détail d'un lot (clic sur une carte de « Enchères de cette session »).
Route::middleware(['auth', SetLocale::ALIAS])
    ->get('products/{product}', [ProductController::class, 'show'])
    ->whereNumber('product')
    ->name('product.show');
