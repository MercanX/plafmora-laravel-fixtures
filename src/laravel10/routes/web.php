<?php

use App\Http\Controllers\FixtureController;
use Illuminate\Support\Facades\Route;

Route::get('/', [FixtureController::class, 'index']);
