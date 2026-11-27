<?php

use App\Http\Backoffice\Premium\Auction\Bid\BidController;
use Illuminate\Support\Facades\Route;

// Middleware (auth, grade P) : Premium/route.php.
Route::get('encheres', [BidController::class, 'index'])->name('bids.index');
