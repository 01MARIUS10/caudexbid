<?php

use App\Http\Middleware\SetLocale;
use App\Http\Site\Profile\ProfileController;
use Illuminate\Support\Facades\Route;

// « Modification des informations personnelles » : ouverte depuis la carte du membre (identifiant + grade) du menu.
Route::middleware(['auth', SetLocale::ALIAS])->prefix('profil')->name('profile.')->group(function () {
    Route::get('/', [ProfileController::class, 'edit'])->name('edit');
    Route::put('/', [ProfileController::class, 'update'])->name('update');
});
