<?php

use App\Http\Backoffice\Admin\LotAndPlant\Achat\AchatController;
use App\Http\Middleware\EnsureGrade;
use App\Domain\User\_UserGrad\Models\Enums\GradeCode;
use Illuminate\Support\Facades\Route;

Route::middleware(['auth', EnsureGrade::for(GradeCode::Admin)])->put('produits/{product}/achat', [AchatController::class, 'define'])->whereNumber('product')->name('products.achat.define');
