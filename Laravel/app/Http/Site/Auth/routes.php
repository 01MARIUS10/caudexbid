<?php

use App\Http\Middleware\SetLocale;
use App\Http\Site\Auth\AuthController;
use Illuminate\Support\Facades\Route;

Route::middleware('guest')->group(function () {
    Route::get('login', [AuthController::class, 'showLogin'])->name('login');
    Route::post('login', [AuthController::class, 'login'])->name('login.attempt');

    // Inscription (grade G, parrain premium obligatoire) : page traduite comme l'accueil.
    Route::middleware(SetLocale::ALIAS)->group(function () {
        Route::get('inscription', [AuthController::class, 'showRegister'])->name('register');
        Route::post('inscription', [AuthController::class, 'register'])->name('register.store');
    });
});

Route::middleware('auth')->post('logout', [AuthController::class, 'logout'])->name('logout');
