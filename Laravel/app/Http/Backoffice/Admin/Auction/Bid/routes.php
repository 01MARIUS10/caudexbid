<?php

use App\Http\Backoffice\Admin\Auction\Bid\BidController;
use App\Http\Middleware\EnsureGrade;
use App\Domain\User\_UserGrad\Models\Enums\GradeCode;
use Illuminate\Support\Facades\Route;

Route::middleware(['auth', EnsureGrade::for(GradeCode::Admin)])->get('encheres', [BidController::class, 'index'])->name('bids.index');
