<?php

use App\Http\Controllers\FixtureController;
use Illuminate\Support\Facades\Route;

Route::get('/', [FixtureController::class, 'index']);
Route::get('/fixture/storage-write', [FixtureController::class, 'storageWrite']);
Route::get('/fixture/dispatch', [FixtureController::class, 'dispatchJob']);
Route::get('/fixture/events', [FixtureController::class, 'events']);
Route::get('/fixture/queue-restart', [FixtureController::class, 'queueRestart']);
