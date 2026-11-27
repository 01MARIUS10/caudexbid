<?php

use App\Http\Backoffice\Admin\LotAndPlant\Plant\PlantController;
use App\Http\Middleware\EnsureGrade;
use App\Domain\User\_UserGrad\Models\Enums\GradeCode;
use Illuminate\Support\Facades\Route;

Route::middleware(['auth', EnsureGrade::for(GradeCode::Admin)])->group(function () {
    Route::get('plantes', [PlantController::class, 'index'])->name('plants.index');
    Route::post('plantes', [PlantController::class, 'store'])->name('plants.store');
    Route::post('plantes/{plant}/image', [PlantController::class, 'image'])->whereNumber('plant')->name('plants.image');
});
