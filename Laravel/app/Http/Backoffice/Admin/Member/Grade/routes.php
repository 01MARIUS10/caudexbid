<?php

use App\Http\Backoffice\Admin\Member\Grade\GradeController;
use App\Http\Middleware\EnsureGrade;
use App\Domain\User\_UserGrad\Models\Enums\GradeCode;
use Illuminate\Support\Facades\Route;

Route::middleware(['auth', EnsureGrade::for(GradeCode::Admin)])->group(function () {
    Route::get('grades', [GradeController::class, 'index'])->name('grades.index');
    Route::post('membres/{member}/grade', [GradeController::class, 'change'])->whereNumber('member')->name('members.grade.change');
});
