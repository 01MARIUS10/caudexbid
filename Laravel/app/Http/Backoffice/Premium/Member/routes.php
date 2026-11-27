<?php

use App\Http\Backoffice\Premium\Member\MemberController;
use Illuminate\Support\Facades\Route;

// Middleware (auth, grade P) : Premium/route.php.
Route::get('membres', [MemberController::class, 'index'])->name('members.index');
Route::get('membres/nouveau', [MemberController::class, 'create'])->name('members.create');
Route::post('membres', [MemberController::class, 'store'])->name('members.store');
Route::get('membres/{member}', [MemberController::class, 'show'])->whereNumber('member')->name('members.show');
Route::post('membres/{member}/grade', [MemberController::class, 'changeGrade'])->whereNumber('member')->name('members.grade');
