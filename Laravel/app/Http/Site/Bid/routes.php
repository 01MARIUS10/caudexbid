<?php

use App\Http\Site\Bid\BidController;
use App\Http\Middleware\SetLocale;
use Illuminate\Support\Facades\Route;

// Écran d'enchère (clic sur « Enchérir » depuis le détail d'un lot) : enchère, Proxy bid, achat immédiat.
// Droits (membres réguliers et premium) : vérifiés par le controller (affichage) et par PlaceBid/BuyNowValidation.
Route::middleware(['auth', SetLocale::ALIAS])->prefix('products/{product}')->whereNumber('product')->group(function () {
    Route::get('bid', [BidController::class, 'create'])->name('product.bid');
    Route::post('bid', [BidController::class, 'store'])->name('product.bid.store');
    Route::post('buy', [BidController::class, 'buy'])->name('product.buy');
});
