<?php

use Illuminate\Http\Request;
use Illuminate\Support\Facades\Route;

Route::get('/user', function (Request $request) {
    return $request->user();
})->middleware('auth:sanctum');

Route::name('api.')->group(function () {
    Route::apiResource('firms', \App\Http\Controllers\Api\FirmController::class);
    Route::apiResource('firms.offices', \App\Http\Controllers\Api\OfficeController::class);
    Route::apiResource('firms.lawyers', \App\Http\Controllers\Api\LawyerController::class);
});
