<?php

use App\Http\Controllers\JobController;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Route;

Route::middleware('auth:sanctum')->get('/user', function (Request $request) {
    return $request->user();
});

//region Jobs Routes
Route::prefix('jobs')->name('jobs')->group(function () {
    Route::post('extract', [JobController::class, 'extract'])->name('extract');
    Route::post('store', [JobController::class, 'store'])->name('store');

    Route::get('report', [JobController::class, 'report'])->name('report');
});
//endregion
