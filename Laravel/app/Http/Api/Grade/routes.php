<?php

use App\Http\Api\Grade\GradeController;
use App\Http\Middleware\EnsureGrade;
use App\Domain\User\_UserGrad\Models\Enums\GradeCode;
use Illuminate\Support\Facades\Route;

Route::middleware('auth:sanctum')->group(function () {
    Route::get('grades', [GradeController::class, 'index']);

    Route::middleware(EnsureGrade::for(GradeCode::Premium, GradeCode::Admin))->group(function () {
        Route::get('grade-changes/candidates', [GradeController::class, 'candidates']);
        Route::post('users/{user}/grade', [GradeController::class, 'change'])->whereNumber('user');
        Route::get('users/{user}/grades', [GradeController::class, 'history'])->whereNumber('user');
    });
});
