<?php

use App\Http\Middleware\SetLocale;
use App\Http\Site\Message\MessageController;
use Illuminate\Support\Facades\Route;

// Messagerie du membre : messages reçus / envoyés, lecture, écriture.
// Qui écrit à qui (G et M → premium ; P et A → tous) : Domain/Message/Actions/SendMessage/SendMessageValidation.
Route::middleware(['auth', SetLocale::ALIAS])->prefix('messages')->name('messages.')->group(function () {
    Route::get('/', [MessageController::class, 'inbox'])->name('inbox');
    Route::get('envoyes', [MessageController::class, 'outbox'])->name('outbox');
    Route::get('nouveau', [MessageController::class, 'create'])->name('create');
    Route::post('/', [MessageController::class, 'store'])->name('store');
    Route::get('{message}', [MessageController::class, 'show'])->whereNumber('message')->name('show');
});
