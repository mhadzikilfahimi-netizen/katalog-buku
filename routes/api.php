<?php

use App\Http\Controllers\Api\SyncController;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Route;
use App\Http\Controllers\Api\BookController;

Route::get('/user', function (Request $request) {
    return $request->user();
})->middleware('auth:sanctum');

Route::apiResource('books', BookController::class);

// routes/api.php
Route::post('/sync', [SyncController::class, 'store'])->middleware('throttle:5,1');
Route::get('/sync-logs', [SyncController::class, 'logs']);
