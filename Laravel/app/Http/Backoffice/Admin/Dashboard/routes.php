<?php

use App\Http\Backoffice\Admin\Dashboard\DashboardController;
use App\Http\Middleware\EnsureGrade;
use App\Domain\User\_UserGrad\Models\Enums\GradeCode;
use Illuminate\Support\Facades\Route;

Route::middleware(['auth', EnsureGrade::for(GradeCode::Admin)])->get('/', DashboardController::class)->name('dashboard');
