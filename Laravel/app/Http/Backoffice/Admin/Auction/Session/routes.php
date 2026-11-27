<?php

use App\Http\Backoffice\Admin\Auction\Session\SessionController;
use App\Http\Middleware\EnsureGrade;
use App\Domain\User\_UserGrad\Models\Enums\GradeCode;
use Illuminate\Support\Facades\Route;

Route::middleware(['auth', EnsureGrade::for(GradeCode::Admin)])->group(function () {
    Route::get('sessions', [SessionController::class, 'index'])->name('sessions.index');
    Route::post('sessions', [SessionController::class, 'store'])->name('sessions.store');
    Route::patch('sessions/{session}/creneau', [SessionController::class, 'updateSchedule'])->whereNumber('session')->name('sessions.schedule');
});
