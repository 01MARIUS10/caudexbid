<?php

use App\Http\Backoffice\Premium\Auction\Session\SessionController;
use Illuminate\Support\Facades\Route;

// Middleware (auth, grade P) : Premium/route.php.
Route::get('sessions', [SessionController::class, 'index'])->name('sessions.index');
