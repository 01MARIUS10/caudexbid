<?php

use App\Http\Api\ProductOwner\ProductOwnerController;
use App\Http\Middleware\EnsureGrade;
use App\Domain\User\_UserGrad\Models\Enums\GradeCode;
use Illuminate\Support\Facades\Route;

Route::middleware(['auth:sanctum', EnsureGrade::for(GradeCode::Admin)])->group(function () {
    Route::get('product-owners', [ProductOwnerController::class, 'index']);
    Route::post('product-owners', [ProductOwnerController::class, 'store']);
});
