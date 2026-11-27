<?php

use App\Http\Api\Achat\AchatController;
use App\Http\Middleware\EnsureGrade;
use App\Domain\User\_UserGrad\Models\Enums\GradeCode;
use Illuminate\Support\Facades\Route;

Route::middleware('auth:sanctum')->group(function () {
    Route::put('products/{product}/achat', [AchatController::class, 'define'])
        ->whereNumber('product')
        ->middleware(EnsureGrade::for(GradeCode::Admin));
    Route::post('products/{product}/achat/confirm', [AchatController::class, 'buy'])
        ->whereNumber('product')
        ->middleware(EnsureGrade::for(GradeCode::Regulier, GradeCode::Premium));
});
